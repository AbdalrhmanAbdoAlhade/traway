<?php

namespace App\Services\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\PartnerLedgerEntry;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Append-only writer for partner_ledger_entries.
 *
 * Idempotent عبر entry_key (unique). لا يُعدّل قيودًا موجودة.
 * يُستدعى من داخل Transaction الأب (مثل checkOut) — لا يفتح transaction بنفسه.
 *
 * التوقيع المالي (amount_cents مُوقَّع):
 *   sale        : +gross   (إجمالي المدفوع من العميل)
 *   commission  : -fee     (عمولة المنصة)
 *   صافي الشريك = sale + commission
 */
class PartnerLedgerService
{
    /**
     * تسجيل إيراد حجز مكتمل: قيد sale + قيد commission (إن وُجدت).
     * idempotent: النداء المتكرر لنفس الحجز يرجع القيود الموجودة بدون تكرار.
     *
     * @return PartnerLedgerEntry[]
     */
    public function recordBookingSale(Booking $booking, ?int $createdBy = null): array
    {
        $orgId = (int) $booking->organization_id;
        $bookingId = (int) $booking->getKey();

        if ($orgId <= 0) {
            throw new BusinessRuleException(
                "Booking #{$bookingId} has no organization_id; cannot write ledger entry."
            );
        }

        $gross = (int) $booking->total_cents;
        $commission = (int) $booking->commission_cents;

        // حجز بقيمة صفر: لا شيء ماليًا يُسجَّل
        if ($gross <= 0) {
            return [];
        }

        if ($commission < 0 || $commission > $gross) {
            throw new BusinessRuleException(
                "Invalid commission ({$commission}) for booking #{$bookingId} with gross {$gross}."
            );
        }

        $entries = [];

        $entries[] = $this->insertOnce([
            'organization_id' => $orgId,
            'entry_key' => "sale:{$bookingId}",
            'type' => PartnerLedgerEntry::TYPE_SALE,
            'amount_cents' => $gross,
            'booking_id' => $bookingId,
            'description' => "Sale for booking #{$bookingId}",
            'created_by' => $createdBy,
        ]);

        if ($commission > 0) {
            $entries[] = $this->insertOnce([
                'organization_id' => $orgId,
                'entry_key' => "commission:{$bookingId}",
                'type' => PartnerLedgerEntry::TYPE_COMMISSION,
                'amount_cents' => -$commission,
                'booking_id' => $bookingId,
                'description' => "Platform commission for booking #{$bookingId}",
                'created_by' => $createdBy,
            ]);
        }

        return $entries;
    }

    /**
     * قيد استرداد للعميل: refund:{refundId} = -amount.
     * idempotent على refund_id. يعكس دائماً مبلغ refund الكامل.
     *
     * @param  int  $refundId  ID صف refunds
     * @param  Booking  $booking  الحجز الأصلي
     * @param  int  $amountCents  موجب. سيُسجَّل بالسالب
     */
    public function recordRefund(int $refundId, Booking $booking, int $amountCents): PartnerLedgerEntry
    {
        if ($amountCents <= 0) {
            throw new BusinessRuleException("Refund amount must be positive (got {$amountCents}).");
        }

        $orgId = (int) $booking->organization_id;
        $bookingId = (int) $booking->getKey();

        if ($orgId <= 0) {
            throw new BusinessRuleException(
                "Booking #{$bookingId} has no organization_id; cannot write refund entry."
            );
        }

        return $this->insertOnce([
            'organization_id' => $orgId,
            'entry_key' => "refund:{$refundId}",
            'type' => PartnerLedgerEntry::TYPE_REFUND,
            'amount_cents' => -$amountCents,
            'booking_id' => $bookingId,
            'refund_id' => $refundId,
            'description' => "Refund #{$refundId} for booking #{$bookingId}",
        ]);
    }

    /**
     * قيد رسوم بوابة الدفع الفعلية: gateway_fee:{paymentId} = -fee.
     *
     * لا يُسجَّل أي قيد إلا عند وصول قيمة مؤكدة من مزوّد الدفع أو من إثبات
     * تحويل يدوي يحمل رسومًا صريحة. القيمة null أو صفر تعني «لا رسوم معروفة»
     * ولا تُنشئ قيدًا وهميًا.
     */
    public function recordGatewayFee(
        int $paymentId,
        Booking $booking,
        ?int $feeCents,
    ): ?PartnerLedgerEntry {
        if ($feeCents === null || $feeCents <= 0) {
            return null;
        }

        $orgId = (int) $booking->organization_id;
        $bookingId = (int) $booking->getKey();

        if ($orgId <= 0) {
            throw new BusinessRuleException(
                "Booking #{$bookingId} has no organization_id; cannot write gateway fee entry."
            );
        }

        return $this->insertOnce([
            'organization_id' => $orgId,
            'entry_key' => "gateway_fee:{$paymentId}",
            'type' => PartnerLedgerEntry::TYPE_GATEWAY_FEE,
            'amount_cents' => -$feeCents,
            'booking_id' => $bookingId,
            'description' => "Payment gateway fee for payment #{$paymentId}",
        ]);
    }

    /**
     * عكس عمولة (كلي أو جزئي) بعد استرداد.
     * قيد موجب من نوع adjustment — لأنه تصحيح وليس commission أصلي.
     * idempotent على commission_reversal:{refundId}.
     *
     * @param  int  $refundId  ID صف refunds
     * @param  Booking  $booking  الحجز الأصلي
     * @param  int  $refundAmountCents  مبلغ الاسترداد (موجب)
     * @return PartnerLedgerEntry|null null لو مفيش commission أو مبلغ العكس صفر
     */
    public function recordCommissionReversal(
        int $refundId,
        Booking $booking,
        int $refundAmountCents
    ): ?PartnerLedgerEntry {
        $totalCents = (int) $booking->total_cents;
        $commissionCents = (int) $booking->commission_cents;

        if ($totalCents <= 0 || $commissionCents <= 0) {
            return null;
        }

        if ($refundAmountCents <= 0) {
            return null;
        }

        // نسبة الاسترداد، مقيّدة بـ [0, 1] للأمان
        $ratio = min(1.0, max(0.0, $refundAmountCents / $totalCents));
        $reversalCents = (int) round($commissionCents * $ratio);

        if ($reversalCents <= 0) {
            return null;
        }

        return $this->insertOnce([
            'organization_id' => (int) $booking->organization_id,
            'entry_key' => "commission_reversal:{$refundId}",
            'type' => PartnerLedgerEntry::TYPE_ADJUSTMENT,
            'amount_cents' => +$reversalCents,
            'booking_id' => (int) $booking->getKey(),
            'refund_id' => $refundId,
            'description' => sprintf(
                'Commission reversal on refund #%d (%.2f%% of %d¢ commission)',
                $refundId,
                $ratio * 100,
                $commissionCents
            ),
        ]);
    }

    /**
     * إدراج قيد idempotent:
     * - إن كان entry_key موجود → يرجع الموجود.
     * - وإلا ينشئه؛ وفي حالة race condition على unique constraint يرجع الموجود.
     */
    private function insertOnce(array $data): PartnerLedgerEntry
    {
        $existing = PartnerLedgerEntry::where('entry_key', $data['entry_key'])->first();
        if ($existing) {
            return $existing;
        }

        try {
            return PartnerLedgerEntry::create($data);
        } catch (UniqueConstraintViolationException $e) {
            return PartnerLedgerEntry::where('entry_key', $data['entry_key'])->firstOrFail();
        }
    }
}
