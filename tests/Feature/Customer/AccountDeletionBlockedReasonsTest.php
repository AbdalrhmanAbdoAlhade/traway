<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\Organization;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountDeletionBlockedReasonsTest extends TestCase
{
    use RefreshDatabase;

    public function test_delete_account_returns_every_blocking_reason_with_a_code(): void
    {
        $user = User::create([
            'name' => 'Traveller',
            'email' => 'traveller@example.test',
            'password' => 'password123',
            'status' => 'active',
        ]);

        $organization = Organization::create([
            'type' => Organization::TYPE_HOTEL,
            'name' => 'Hotel Co',
            'slug' => 'hotel-co',
            'status' => Organization::STATUS_ACTIVE,
        ]);
        $hotel = $organization->hotels()->create(['name' => ['en' => 'H'], 'city' => 'Amman']);
        $roomType = RoomType::create([
            'hotel_id' => $hotel->id,
            'name' => ['en' => 'Double'],
            'max_adults' => 2,
            'max_children' => 0,
            'max_occupancy' => 2,
            'total_units' => 5,
            'base_price_cents' => 10000,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'reference' => 'TRW-HOT-'.Str::upper(Str::random(8)),
            'service' => Booking::SERVICE_HOTEL,
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'hotel_id' => $hotel->id,
            'status' => Booking::STATUS_CONFIRMED,
            'total_cents' => 20000,
            'currency' => 'USD',
        ]);

        HotelBooking::create([
            'booking_id' => $booking->id,
            'hotel_id' => $hotel->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDays(2)->toDateString(),
            'check_out' => now()->addDays(4)->toDateString(),
            'nights' => 2,
            'adults' => 1,
            'children' => 0,
            'rooms' => 1,
            'payment_timing' => 'pay_now',
            'guest_name' => 'Traveller',
        ]);

        $this->actingAs($user, 'sanctum');

        $this->deleteJson('/api/v1/profile', ['password' => 'password123'])
            ->assertStatus(422)
            ->assertJsonPath('data.status', 'blocked')
            ->assertJsonPath('blocked_reasons.0.code', 'upcoming_trip')
            ->assertJsonPath('blocked_reasons.0.message', fn ($message) => is_string($message) && $message !== '');
    }
}
