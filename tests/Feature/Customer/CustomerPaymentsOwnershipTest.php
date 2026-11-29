<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPaymentsOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_list_and_summary_only_include_the_authenticated_owner(): void
    {
        $owner = $this->customer('pay-owner@example.test');
        $other = $this->customer('pay-other@example.test');

        Payment::create([
            'reference' => 'PAY-OWN-1',
            'booking_id' => $this->booking($owner)->id,
            'user_id' => $owner->id,
            'provider' => 'test',
            'idempotency_key' => 'pay-own-1',
            'amount_cents' => 12500,
            'currency' => 'USD',
            'status' => Payment::STATUS_CAPTURED,
            'captured_at' => now(),
        ]);
        Payment::create([
            'reference' => 'PAY-OTHER-1',
            'booking_id' => $this->booking($other)->id,
            'user_id' => $other->id,
            'provider' => 'test',
            'idempotency_key' => 'pay-other-1',
            'amount_cents' => 9900,
            'currency' => 'USD',
            'status' => Payment::STATUS_CAPTURED,
            'captured_at' => now(),
        ]);

        $this->actingAs($owner, 'sanctum');

        $this->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference', 'PAY-OWN-1');

        $this->getJson('/api/v1/payments/summary')
            ->assertOk()
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.total_paid_cents', 12500);
    }

    public function test_another_customers_payment_is_not_found_and_validation_is_enforced(): void
    {
        $owner = $this->customer('pay-owner2@example.test');
        $other = $this->customer('pay-other2@example.test');
        $foreign = Payment::create([
            'reference' => 'PAY-FOREIGN-1',
            'booking_id' => $this->booking($other)->id,
            'user_id' => $other->id,
            'provider' => 'test',
            'idempotency_key' => 'pay-foreign-1',
            'amount_cents' => 5000,
            'currency' => 'USD',
            'status' => Payment::STATUS_CAPTURED,
            'captured_at' => now(),
        ]);

        $this->actingAs($owner, 'sanctum');
        $this->getJson('/api/v1/payments/'.$foreign->id)->assertNotFound();
        $this->getJson('/api/v1/payments?status=not-a-status')->assertUnprocessable();
    }

    private function booking(User $user): Booking
    {
        return Booking::create([
            'reference' => 'TRW-PAY-'.strtoupper(substr(md5($user->email.microtime()), 0, 8)),
            'service' => Booking::SERVICE_HOTEL,
            'user_id' => $user->id,
            'status' => Booking::STATUS_CONFIRMED,
            'total_cents' => 10000,
            'currency' => 'USD',
        ]);
    }

    private function customer(string $email): User
    {
        return User::create([
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password123',
            'status' => 'active',
        ]);
    }
}
