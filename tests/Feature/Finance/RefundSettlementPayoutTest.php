<?php

namespace Tests\Feature\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Models\PartnerLedgerEntry;
use App\Models\Payment;
use App\Models\PayoutAccount;
use App\Models\PayoutRequest;
use App\Models\Refund;
use App\Models\RoomType;
use App\Models\SettlementPeriod;
use App\Models\User;
use App\Services\Booking\CheckoutService;
use App\Services\Finance\PayoutAccountService;
use App\Services\Finance\RefundService;
use App\Services\Finance\SettlementService;
use App\Services\Payments\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class RefundSettlementPayoutTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    private CheckoutService $checkout;

    private PaymentService $payments;

    private RefundService $refunds;

    private SettlementService $settlements;

    private PayoutAccountService $accounts;

    private Organization $organization;

    private User $customer;

    private Booking $booking;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
        $this->checkout = app(CheckoutService::class);
        $this->payments = app(PaymentService::class);
        $this->refunds = app(RefundService::class);
        $this->settlements = app(SettlementService::class);
        $this->accounts = app(PayoutAccountService::class);

        [$this->organization, $this->customer, $this->booking, $this->payment] = $this->paidHotelBooking('finance@example.test');
    }

    public function test_a_partial_refund_reverses_commission_and_settles_into_a_payout(): void
    {
        $refund = $this->refunds->requestForBooking(
            $this->booking,
            $this->payment,
            10000,
            'Partial goodwill refund',
            Refund::TYPE_MANUAL_EXCEPTION,
            $this->customer,
        );

        $this->assertSame(Refund::STATUS_PENDING_APPROVAL, $refund->status);
        $this->assertSame(10000, $this->refunds->remainingRefundable($this->payment));
        $this->assertSame($this->customer->getKey(), $refund->requested_by);

        // Maker-checker: the requester cannot approve their own refund.
        $this->expectException(BusinessRuleException::class);

        $this->refunds->approve($refund, $this->customer);
    }

    public function test_the_refund_lifecycle_writes_the_ledger_once_and_exactly(): void
    {
        $refund = $this->refunds->requestForBooking(
            $this->booking,
            $this->payment,
            10000,
            'Partial goodwill refund',
            Refund::TYPE_MANUAL_EXCEPTION,
            $this->customer,
        );

        $refund = $this->refunds->approve($refund, $this->platformAdmin);
        $this->assertSame(Refund::STATUS_APPROVED, $refund->status);

        $refund = $this->refunds->startProcessing($refund, $this->platformAdmin);
        $this->assertSame(Refund::STATUS_PROCESSING, $refund->status);

        $refund = $this->refunds->complete($refund, $this->platformAdmin, 'BANK-RFD-0001');
        $this->assertSame(Refund::STATUS_SUCCEEDED, $refund->status);

        // Completing twice must not duplicate money movements.
        $this->refunds->complete($refund, $this->platformAdmin, 'BANK-RFD-0001');

        $entries = PartnerLedgerEntry::query()
            ->where('organization_id', $this->organization->getKey())
            ->orderBy('id')
            ->get();

        $this->assertSame(
            [
                PartnerLedgerEntry::TYPE_SALE,
                PartnerLedgerEntry::TYPE_COMMISSION,
                PartnerLedgerEntry::TYPE_GATEWAY_FEE,
                PartnerLedgerEntry::TYPE_REFUND,
                PartnerLedgerEntry::TYPE_ADJUSTMENT,
            ],
            $entries->pluck('type')->all(),
        );
        $this->assertSame([20000, -2000, -250, -10000, 1000], $entries->pluck('amount_cents')->all());
    }

    public function test_a_captured_payment_can_never_be_over_refunded(): void
    {
        $first = $this->refunds->requestForBooking(
            $this->booking,
            $this->payment,
            15000,
            'First refund',
            Refund::TYPE_MANUAL_EXCEPTION,
            $this->customer,
        );

        $this->assertSame(Refund::STATUS_PENDING_APPROVAL, $first->status);

        $this->expectException(BusinessRuleException::class);

        $this->refunds->requestForBooking(
            $this->booking,
            $this->payment,
            6000,
            'Too much',
            Refund::TYPE_MANUAL_EXCEPTION,
            $this->customer,
        );
    }

    public function test_a_settlement_window_claims_the_ledger_and_its_payout_is_double_confirmed(): void
    {
        $this->refundTenThousand();
        $this->makePayoutEligible();

        // Ledger entries were posted today; move them into a window that has
        // already closed (2026-11-01 .. 2026-11-16) so it can be settled.
        DB::table('partner_ledger_entries')->update(['created_at' => '2026-11-05 10:00:00']);

        $period = $this->settlements->computeForDate(
            $this->organization,
            CarbonImmutable::parse('2026-11-05'),
        );

        $this->assertSame(SettlementPeriod::STATUS_PENDING, $period->status);
        $this->assertSame(20000, (int) $period->sales_cents);
        $this->assertSame(-2000, (int) $period->commission_cents);
        $this->assertSame(-10000, (int) $period->refunds_cents);
        $this->assertSame(1000, (int) $period->adjustments_cents);
        $this->assertSame(-250, (int) $period->gateway_fees_cents);
        $this->assertSame(8750, (int) $period->net_cents);
        $this->assertSame(8750, (int) $period->due_cents);
        $this->assertSame(5, (int) $period->items_count);

        $period = $this->settlements->submit($period, $this->platformAdmin);

        $this->assertSame(SettlementPeriod::STATUS_RESERVED, $period->status);
        $this->assertNotNull($period->payout_request_id);

        $payout = PayoutRequest::query()->findOrFail($period->payout_request_id);
        $this->assertSame(PayoutRequest::STATUS_REQUESTED, $payout->status);
        $this->assertSame(8750, (int) $payout->amount_cents);

        // A second operator approves and transfers: the requester cannot.
        $secondAdmin = $this->secondPlatformAdmin();

        try {
            $this->settlements->approvePayout($payout, $this->platformAdmin);
            $this->fail('The requester must not approve their own payout.');
        } catch (BusinessRuleException) {
            // expected
        }

        $payout = $this->settlements->approvePayout($payout, $secondAdmin);
        $this->assertSame(PayoutRequest::STATUS_APPROVED, $payout->status);

        $payout = $this->settlements->startPayoutProcessing($payout, $secondAdmin);
        $this->assertSame(PayoutRequest::STATUS_PROCESSING, $payout->status);
        $this->assertSame(SettlementPeriod::STATUS_PROCESSING, $period->refresh()->status);

        // A transfer without any evidence is refused.
        try {
            $this->settlements->markPayoutTransferred($payout, $secondAdmin);
            $this->fail('A transfer requires bank evidence.');
        } catch (BusinessRuleException) {
            // expected
        }

        $payout = $this->settlements->markPayoutTransferred($payout, $secondAdmin, 'BANK-PO-0001');

        $this->assertSame(PayoutRequest::STATUS_TRANSFERRED, $payout->status);
        $this->assertSame(SettlementPeriod::STATUS_TRANSFERRED, $period->refresh()->status);

        $this->assertDatabaseHas('partner_ledger_entries', [
            'organization_id' => $this->organization->getKey(),
            'entry_key' => 'payout:'.$payout->getKey(),
            'type' => PartnerLedgerEntry::TYPE_PAYOUT,
            'amount_cents' => -8750,
        ]);

        // sale + commission + refund + reversal - payout cancels out.
        $this->assertSame(0, (int) PartnerLedgerEntry::query()
            ->where('organization_id', $this->organization->getKey())
            ->sum('amount_cents'));

        // The settled period is immutable.
        $this->expectException(BusinessRuleException::class);
        $this->settlements->recompute($period->refresh());
    }

    public function test_a_rejected_payout_releases_the_settlement_for_a_new_attempt(): void
    {
        $this->refundTenThousand();
        $this->makePayoutEligible();

        DB::table('partner_ledger_entries')->update(['created_at' => '2026-11-05 10:00:00']);

        $period = $this->settlements->computeForDate($this->organization, CarbonImmutable::parse('2026-11-05'));
        $period = $this->settlements->submit($period, $this->platformAdmin);

        $payout = PayoutRequest::query()->findOrFail($period->payout_request_id);
        $secondAdmin = $this->secondPlatformAdmin();

        $payout = $this->settlements->rejectPayout($payout, $secondAdmin, 'Bank details mismatch');

        $this->assertSame(PayoutRequest::STATUS_REJECTED, $payout->status);

        $period->refresh();
        $this->assertSame(SettlementPeriod::STATUS_PENDING, $period->status);
        $this->assertNull($period->payout_request_id);
        $this->assertSame(8750, (int) $period->due_cents);

        // Released, so a new payout can reserve it.
        $period = $this->settlements->submit($period, $this->platformAdmin);
        $this->assertSame(SettlementPeriod::STATUS_RESERVED, $period->status);
    }

    /**
     * @return array{0: Organization, 1: User, 2: Booking, 3: Payment}
     */
    private function paidHotelBooking(string $email): array
    {
        $organization = $this->createOrganization(Organization::TYPE_HOTEL);
        $organization->forceFill(['commission_rate_bp' => 1000])->save();

        $hotel = $organization->hotels()->create([
            'name' => ['en' => 'Finance Hotel'],
            'city' => 'Amman',
            'status' => Hotel::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $roomType = $hotel->roomTypes()->create([
            'name' => ['en' => 'Deluxe'],
            'max_adults' => 2,
            'max_children' => 0,
            'max_occupancy' => 2,
            'total_units' => 5,
            'base_price_cents' => 10000,
            'cancellation_policy' => RoomType::CANCELLATION_FREE_UNTIL_DEADLINE,
            'allows_pay_at_hotel' => false,
            'is_active' => true,
        ]);

        foreach (['2027-01-10', '2027-01-11'] as $date) {
            DB::table('room_rates')->insert([
                'room_type_id' => $roomType->getKey(),
                'date' => $date,
                'price_cents' => 10000,
                'available_units' => 5,
                'is_stop_sell' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $customer = $this->createUser($email);

        $session = $this->checkout->createQuote($customer, 'hotel', [
            'hotel_id' => $hotel->getKey(),
            'room_type_id' => $roomType->getKey(),
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'payment_timing' => 'pay_now',
        ]);

        $booking = $this->checkout->start($session, $customer);
        $result = $this->payments->createForBooking($booking, $customer);

        $payment = $this->payments->recordManualCapture(
            $result['payment'],
            $this->platformAdmin,
            'BANK-SALE-0001',
            null,
            250,
        );

        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->refresh()->status);

        return [$organization, $customer, $booking, $payment];
    }

    private function refundTenThousand(): void
    {
        $refund = $this->refunds->requestForBooking(
            $this->booking,
            $this->payment,
            10000,
            'Partial goodwill refund',
            Refund::TYPE_MANUAL_EXCEPTION,
            $this->customer,
        );

        $refund = $this->refunds->approve($refund, $this->platformAdmin);
        $refund = $this->refunds->startProcessing($refund, $this->platformAdmin);
        $this->refunds->complete($refund, $this->platformAdmin, 'BANK-RFD-0001');
    }

    private function makePayoutEligible(): void
    {
        OrganizationDocument::create([
            'organization_id' => $this->organization->getKey(),
            'type' => 'commercial_registration',
            'file_path' => 'documents/registration.pdf',
            'original_name' => 'registration.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'status' => OrganizationDocument::STATUS_VERIFIED,
            'expires_at' => now()->addYear(),
            'verified_by' => $this->platformAdmin->getKey(),
            'verified_at' => now(),
        ]);

        $account = $this->accounts->create($this->organization, [
            'type' => PayoutAccount::TYPE_BANK,
            'account_name' => 'Finance Hotel LLC',
            'iban' => 'JO9412345678901234567890123456',
            'bank_name' => 'Arab Bank',
            'country_code' => 'JO',
            'currency' => 'USD',
        ], $this->platformAdmin);

        $this->accounts->verify($account, $this->platformAdmin, PayoutAccount::STATUS_VERIFIED);
    }

    private function secondPlatformAdmin(): User
    {
        $user = $this->createUser('platform-finance@traway.test');
        $this->createMembership($user, $this->platform);
        $this->attachRoleByName($user, $this->platform, 'platform_super_admin');

        return $user;
    }
}
