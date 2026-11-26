<?php

namespace App\Services\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\PartnerLedgerEntry;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;

class RefundService
{
    public function __construct(private PartnerLedgerService $ledger)
    {
    }

    /**
     * يُنهي دورة الاسترداد: يضع refund.status='completed'
     * ثم ينشئ قيد refund + قيد عكس العمولة (لو لزم).
     *
     * آمن للنداء المتكرر: لو الـ refund حالة completed بالفعل → يرجع بدون جديد.
     *
     * @return array{refund: Refund, entries: PartnerLedgerEntry[]}
     */
         public function complete(Refund $refund, ?int $actorUserId = null): array
    {
        return DB::transaction(function () use ($refund, $actorUserId) {
            $fresh = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());
            $finalStatus = Refund::STATUS_SUCCEEDED;

            if ($fresh->status === $finalStatus) {
                $existing = PartnerLedgerEntry::whereIn('entry_key', [
                    "refund:{$fresh->id}",
                    "commission_reversal:{$fresh->id}",
                ])->get()->all();

                return ['refund' => $fresh, 'entries' => $existing];
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($fresh->booking_id);

            $amount = (int) ($fresh->amount_cents ?? 0);
            $total  = (int) ($booking->total_cents ?? 0);

            if ($amount <= 0) {
                throw new BusinessRuleException("Refund #{$fresh->id} has invalid amount ({$amount}).");
            }
            if ($amount > $total) {
                throw new BusinessRuleException(
                    "Refund #{$fresh->id} amount ({$amount}) exceeds booking total ({$total})."
                );
            }

            $alreadyRefundedAbs = (int) abs(
                PartnerLedgerEntry::query()
                    ->where('booking_id', $booking->getKey())
                    ->where('type', PartnerLedgerEntry::TYPE_REFUND)
                    ->sum('amount_cents')
            );

            if ($alreadyRefundedAbs + $amount > $total) {
                throw new BusinessRuleException(
                    "Cumulative refunds for booking #{$booking->id} would exceed total."
                );
            }

            $refundEntry = $this->ledger->recordRefund((int) $fresh->id, $booking, $amount);
            $reversal    = $this->ledger->recordCommissionReversal((int) $fresh->id, $booking, $amount);

            $fresh->update([
                'status'       => $finalStatus,
                'approved_by'  => $fresh->approved_by ?? $actorUserId,
                'approved_at'  => $fresh->approved_at ?? now(),
                'processed_at' => now(),
            ]);

            return [
                'refund'  => $fresh->fresh(),
                'entries' => array_values(array_filter([$refundEntry, $reversal])),
            ];
        });
    }
    /**
     * إلغاء استرداد لم يُكمل بعد.
     * لا يُنشئ قيود (لأنه لم يُكمل أساسًا).
     */
       public function cancel(Request $request, Refund $refund): JsonResponse
    {
        if (! $request->user()->hasRole('platform_super_admin')) {
            abort(403, 'Only platform administrators can cancel refunds.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        return response()->json([
            'data' => $this->refunds->cancel($refund, $validated['reason'] ?? null),
        ]);
    }
}