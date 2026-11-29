<?php

namespace Tests\Feature\Booking;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\PriceChangedException;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Organization;
use App\Models\PartnerLedgerEntry;
use App\Models\Payment;
use App\Models\RoomRate;
use App\Models\RoomType;
use App\Services\Booking\CheckoutService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTenants;
use Tests\TestCase;

class CheckoutPaymentFlowTest extends TestCase
{
    use BuildsTenants;
    use RefreshDatabase;

    private CheckoutService $checkout;

    private PaymentService $payments;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootTenants();
        $this->checkout = app(CheckoutService::class);
        $this->payments = app(PaymentService::class);
    }

    public function test_a_hotel_quote_can_be_started_paid_manually_and_confirmed(): void
    {
        [$organization, $hotel, $roomType, $payload] = $this->hotelScenario();
        $customer = $this->createUser('customer@example.test');

        $session = $this->checkout->createQuote($customer, 'hotel', $payload);

        $this->assertSame(20000, $session->quoted_total_cents);
        $this->assertSame(2000, (int) $session->quote['pricing']['commission_cents']);

        $booking = $this->checkout->start($session, $customer);

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
        $this->assertSame(20000, (int) $booking->total_cents);
        $this->assertSame(2000, (int) $booking->commission_cents);
        $this->assertSame(4, (int) $roomType->rates()->where('date', $payload['check_in'])->value('available_units'));

        $result = $this->payments->createForBooking($booking, $customer);

        $this->assertFalse($result['gateway']['available']);
        $this->assertSame(Payment::STATUS_PENDING, $result['payment']->status);
        $this->assertNull($result['payment']->provider_payment_id);

        $payment = $this->payments->recordManualCapture(
            $result['payment'],
            $this->platformAdmin,
            'BANK-REF-0001',
            'receipts/bank-0001.pdf',
            250,
        );

        $this->assertSame(Payment::STATUS_CAPTURED, $payment->status);
        $this->assertSame('manual', $payment->provider);
        $this->assertSame('BANK-REF-0001', $payment->provider_payment_id);
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->refresh()->status);

        $entries = PartnerLedgerEntry::query()
            ->where('organization_id', $organization->getKey())
            ->orderBy('id')
            ->get();

        $this->assertSame(
            [PartnerLedgerEntry::TYPE_SALE, PartnerLedgerEntry::TYPE_COMMISSION, PartnerLedgerEntry::TYPE_GATEWAY_FEE],
            $entries->pluck('type')->all(),
        );
        $this->assertSame([20000, -2000, -250], $entries->pluck('amount_cents')->all());

        // Capturing again is idempotent and never duplicates the ledger.
        $again = $this->payments->recordManualCapture($payment, $this->platformAdmin, 'BANK-REF-0001');

        $this->assertSame($payment->getKey(), $again->getKey());
        $this->assertSame(3, PartnerLedgerEntry::query()->where('organization_id', $organization->getKey())->count());
    }

    public function test_a_changed_price_requires_explicit_acceptance_before_a_booking_is_created(): void
    {
        [, , $roomType, $payload] = $this->hotelScenario();
        $customer = $this->createUser('price-change@example.test');

        $session = $this->checkout->createQuote($customer, 'hotel', $payload);

        RoomRate::query()
            ->where('room_type_id', $roomType->getKey())
            ->update(['price_cents' => 12000]);

        try {
            $this->checkout->start($session, $customer);
            $this->fail('A changed price must not be charged silently.');
        } catch (PriceChangedException $e) {
            $this->assertSame(20000, $e->quotedTotalCents);
            $this->assertSame(24000, $e->revalidatedTotalCents);
        }

        $session->refresh();
        $this->assertSame('price_changed', $session->status);
        $this->assertSame(24000, (int) $session->revalidated_total_cents);

        $session = $this->checkout->revalidate($session, $customer);
        $this->assertSame('price_changed', $session->status);

        $session = $this->checkout->acceptPrice($session, $customer);
        $this->assertSame('open', $session->status);
        $this->assertSame(24000, (int) $session->quoted_total_cents);

        $booking = $this->checkout->start($session, $customer);

        $this->assertSame(24000, (int) $booking->total_cents);
    }

    public function test_inventory_is_not_oversold_when_two_quotes_compete_for_the_last_room(): void
    {
        [, , $roomType, $payload] = $this->hotelScenario(availableUnits: 1);
        $customer = $this->createUser('oversell@example.test');

        $first = $this->checkout->createQuote($customer, 'hotel', $payload);
        $second = $this->checkout->createQuote($customer, 'hotel', $payload);

        $this->checkout->start($first, $customer);

        $this->expectException(BusinessRuleException::class);

        $this->checkout->start($second, $customer);
    }

    public function test_checkout_creation_is_idempotent_for_the_same_key(): void
    {
        [, , , $payload] = $this->hotelScenario();
        $customer = $this->createUser('idempotent@example.test');

        $first = $this->checkout->createQuote($customer, 'hotel', $payload, null, 'checkout-key-1');
        $second = $this->checkout->createQuote($customer, 'hotel', $payload, null, 'checkout-key-1');

        $this->assertSame($first->getKey(), $second->getKey());
    }

    /**
     * @return array{0: Organization, 1: Hotel, 2: RoomType, 3: array<string, mixed>}
     */
    private function hotelScenario(int $availableUnits = 5): array
    {
        $organization = $this->createOrganization(Organization::TYPE_HOTEL);
        $organization->forceFill(['commission_rate_bp' => 1000])->save();

        $hotel = $organization->hotels()->create([
            'name' => ['en' => 'Test Hotel'],
            'city' => 'Amman',
            'status' => Hotel::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $roomType = $hotel->roomTypes()->create([
            'name' => ['en' => 'Deluxe'],
            'max_adults' => 2,
            'max_children' => 0,
            'max_occupancy' => 2,
            'total_units' => $availableUnits,
            'base_price_cents' => 10000,
            'cancellation_policy' => RoomType::CANCELLATION_FREE_UNTIL_DEADLINE,
            'allows_pay_at_hotel' => false,
            'is_active' => true,
        ]);

        $checkIn = '2027-01-10';
        $checkOut = '2027-01-12';

        // The calendar is written through the rate service in production, which
        // stores date-only strings. Insert the same shape here so SQLite and
        // MySQL compare dates identically.
        foreach ([$checkIn, '2027-01-11'] as $date) {
            \DB::table('room_rates')->insert([
                'room_type_id' => $roomType->getKey(),
                'date' => $date,
                'price_cents' => 10000,
                'available_units' => $availableUnits,
                'is_stop_sell' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [$organization, $hotel, $roomType, [
            'hotel_id' => $hotel->getKey(),
            'room_type_id' => $roomType->getKey(),
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'rooms' => 1,
            'adults' => 2,
            'children' => 0,
            'payment_timing' => 'pay_now',
        ]];
    }
}
