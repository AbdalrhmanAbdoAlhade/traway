<?php

namespace Tests\Feature\Customer;

use App\Models\Faq;
use App\Models\FeaturedDestination;
use App\Models\LegalPage;
use App\Models\Location;
use App\Models\Offer;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewCustomerSurfacesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_offers_destinations_faq_and_legal_are_available(): void
    {
        Offer::create([
            'category' => 'tour',
            'title' => ['en' => 'Summer offer', 'ar' => 'عرض الصيف'],
            'is_active' => true,
        ]);

        FeaturedDestination::create([
            'region' => 'gulf',
            'name' => ['en' => 'Dubai', 'ar' => 'دبي'],
            'city' => 'Dubai',
            'is_active' => true,
        ]);

        Faq::create([
            'category' => 'booking',
            'question' => ['en' => 'How?', 'ar' => 'كيف؟'],
            'answer' => ['en' => 'Like this.', 'ar' => 'هكذا.'],
        ]);

        LegalPage::create([
            'slug' => 'terms',
            'title' => ['en' => 'Terms', 'ar' => 'الشروط'],
            'sections' => [['n' => 1, 'heading' => ['en' => 'Use'], 'paragraph' => ['en' => 'Rules']]],
        ]);

        $this->getJson('/api/v1/offers')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/featured-destinations?region=gulf')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/faq?q=How')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/legal/terms')->assertOk()->assertJsonPath('data.type', 'terms');
        $this->getJson('/api/v1/legal/refund')->assertNotFound();
    }

    public function test_locations_support_search_and_pagination(): void
    {
        Location::create([
            'type' => 'airport',
            'city' => 'Dubai',
            'country' => 'United Arab Emirates',
            'country_code' => 'AE',
            'airport' => 'Dubai International',
            'iata' => 'DXB',
            'is_popular' => true,
        ]);

        $this->getJson('/api/v1/locations?q=DXB')->assertOk()->assertJsonPath('data.0.iata', 'DXB');
        $this->getJson('/api/v1/locations?popular=1&type=airport')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_a_customer_can_create_and_reply_to_a_ticket_but_cannot_read_another(): void
    {
        $customer = $this->user('customer@example.test');
        $this->actingAs($customer, 'sanctum');

        $response = $this->postJson('/api/v1/support/tickets', [
            'subject' => 'Where is my booking?',
            'category' => 'booking',
            'body' => 'Please help.',
        ])->assertCreated();

        $ticketId = $response->json('data.id');
        $this->assertNotEmpty(SupportTicket::query()->findOrFail($ticketId)->reference);

        $this->postJson('/api/v1/support/tickets/'.$ticketId.'/reply', ['body' => 'Any update?'])
            ->assertCreated();

        $other = $this->user('other@example.test');
        $this->actingAs($other, 'sanctum');
        $this->getJson('/api/v1/support/tickets/'.$ticketId)->assertNotFound();
    }

    public function test_notification_preferences_round_trip(): void
    {
        $customer = $this->user('prefs@example.test');
        $this->actingAs($customer, 'sanctum');

        $this->getJson('/api/v1/notification-preferences')
            ->assertOk()
            ->assertJsonPath('data.preferences.bookings.in_app', true);

        $this->putJson('/api/v1/notification-preferences', [
            'preferences' => ['offers' => ['in_app' => false]],
        ])->assertOk()->assertJsonPath('data.preferences.offers.in_app', false);
    }

    private function user(string $email): User
    {
        return User::create([
            'name' => 'Customer',
            'email' => $email,
            'password' => 'password123',
            'status' => 'active',
        ]);
    }
}
