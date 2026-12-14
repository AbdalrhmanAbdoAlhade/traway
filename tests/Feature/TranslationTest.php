<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\TripStatus;
use App\Enums\TripType;
use App\Http\Resources\TripResource;
use App\Models\Partner;
use App\Models\RoomType;
use App\Models\Trip;
use App\Models\VisaOfferingDocument;
use App\Models\VisaTypeDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bilingual_columns_exist_after_migrations(): void
    {
        $tables = [
            'partners' => ['name', 'name_ar', 'name_en', 'city', 'city_ar', 'city_en'],
            'trips' => ['name', 'name_ar', 'name_en', 'destination_ar', 'destination_en', 'description_ar', 'description_en'],
            'room_types' => ['name_ar', 'name_en', 'bed_type_ar', 'bed_type_en'],
            'hotel_profiles' => ['name_ar', 'name_en', 'city_ar', 'city_en', 'description_ar', 'description_en'],
            'company_profiles' => ['about_ar', 'about_en'],
            'visa_countries' => ['name_ar', 'name_en'],
            'visa_types' => ['name_ar', 'name_en'],
            'visa_type_documents' => ['name_ar', 'name_en'],
            'visa_offering_documents' => ['name_ar', 'name_en'],
        ];

        foreach ($tables as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertTrue(
                    Schema::hasColumn($table, $column),
                    "Missing column {$table}.{$column}"
                );
            }
        }
    }

    public function test_trip_returns_english_then_arabic_fallback(): void
    {
        $trip = new Trip();
        $trip->setRawAttributes([
            'name' => 'عربي',
            'name_ar' => 'عربي',
            'name_en' => 'English',
            'destination' => 'القاهرة',
            'destination_ar' => 'القاهرة',
            'destination_en' => null,
        ]);

        app()->setLocale('en');
        $this->assertSame('English', $trip->name);
        $this->assertSame('القاهرة', $trip->destination, 'English is empty, so Arabic must be used.');

        app()->setLocale('ar');
        $this->assertSame('عربي', $trip->name);
        $this->assertSame(['ar' => 'عربي', 'en' => 'English'], $trip->name_i18n);
    }

    public function test_empty_requested_locale_falls_back_to_other_language(): void
    {
        $trip = new Trip();
        $trip->setRawAttributes([
            'name_ar' => '',
            'name_en' => 'Only English',
        ]);

        app()->setLocale('ar');

        $this->assertSame('Only English', $trip->name);
    }

    public function test_normalize_maps_legacy_name_to_arabic_without_faking_english(): void
    {
        $data = Trip::normalizeBilingualData([
            'name' => 'رحلة عربية',
            'destination' => 'الجيزة',
        ]);

        $this->assertSame('رحلة عربية', $data['name_ar']);
        $this->assertSame('الجيزة', $data['destination_ar']);
        $this->assertSame('رحلة عربية', $data['name']);
        $this->assertArrayNotHasKey('name_en', $data);

        $englishOnly = Trip::normalizeBilingualData(['name_en' => 'English only']);
        $this->assertArrayNotHasKey('name_ar', $englishOnly);
        $this->assertSame('English only', $englishOnly['name_en']);
    }

    public function test_room_type_and_visa_document_models_localize(): void
    {
        $room = new RoomType();
        $room->setRawAttributes([
            'name_ar' => 'جناح',
            'name_en' => 'Suite',
            'bed_type_ar' => 'سرير كينج',
            'bed_type_en' => '',
        ]);

        app()->setLocale('en');
        $this->assertSame('Suite', $room->name);
        $this->assertSame('سرير كينج', $room->bed_type);

        $document = new VisaTypeDocument();
        $document->setRawAttributes(['name_ar' => 'جواز السفر', 'name_en' => 'Passport']);
        $this->assertSame('Passport', $document->name);

        $offeringDocument = new VisaOfferingDocument();
        $offeringDocument->setRawAttributes(['name_ar' => 'صورة', 'name_en' => 'Photo']);
        $this->assertSame('Photo', $offeringDocument->name);
    }

    public function test_partner_city_and_trip_resource_localize_per_request_locale(): void
    {
        $partner = Partner::create(Partner::normalizeBilingualData([
            'type' => PartnerType::TourismCompany->value,
            'name' => 'شركة النيل',
            'name_en' => 'Nile Company',
            'city' => 'القاهرة',
            'city_en' => 'Cairo',
            'status' => 'active',
        ]));

        $trip = Trip::create(Trip::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name' => 'رحلة الأهرامات',
            'name_en' => 'Pyramids Tour',
            'type' => TripType::DailyTour->value,
            'destination' => 'الجيزة',
            'destination_en' => 'Giza',
            'duration' => '8 ساعات',
            'adult_price' => 100,
            'max_group_size' => 10,
            'status' => TripStatus::Published->value,
        ]));

        app()->setLocale('en');

        $this->assertSame('Nile Company', $partner->fresh()->name);
        $this->assertSame('Cairo', $partner->fresh()->city);
        $this->assertSame('Pyramids Tour', $trip->fresh()->name);

        $array = (new TripResource($trip->fresh()))->toArray(Request::create('/api/v1/customer/tours/1'));

        $this->assertSame('Pyramids Tour', $array['name']);
        $this->assertSame('Giza', $array['destination']);

        $adminRequest = Request::create('/api/v1/admin/trips/1');
        $adminRequest->attributes->set('is_admin_request', true);
        $this->app->instance('request', $adminRequest);

        $adminArray = (new TripResource($trip->fresh()))->toArray($adminRequest);

        $this->assertSame(['ar' => 'رحلة الأهرامات', 'en' => 'Pyramids Tour'], $adminArray['name']);
        $this->assertSame(['ar' => 'رحلة الأهرامات', 'en' => 'Pyramids Tour'], $adminArray['name_i18n']);
    }

    public function test_locale_middleware_reads_query_param_and_accept_language(): void
    {
        $middleware = new \App\Http\Middleware\SetLocale();

        $middleware->handle(Request::create('/api/v1/customer/tours?lang=en'), fn ($request) => response('ok'));
        $this->assertSame('en', app()->getLocale());

        $request = Request::create('/api/v1/customer/tours');
        $request->headers->set('Accept-Language', 'ar-EG,ar;q=0.9,en;q=0.8');
        $middleware->handle($request, fn ($r) => response('ok'));
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_visa_offering_documents_accept_arabic_name_without_legacy_name(): void
    {
        $rules = array_filter(
            (new \App\Http\Requests\Visa\StoreVisaOfferingRequest())->rules(),
            fn ($key) => str_starts_with($key, 'documents'),
            ARRAY_FILTER_USE_KEY
        );

        $validator = \Illuminate\Support\Facades\Validator::make([
            'documents' => [
                ['name_ar' => 'صورة جواز السفر', 'format' => 'PDF'],
                ['name_en' => 'Personal photo', 'format' => 'JPG'],
            ],
        ], $rules);

        $this->assertTrue($validator->passes(), (string) $validator->errors());
    }

    public function test_customer_tours_api_returns_requested_language_and_supports_bilingual_search(): void
    {
        $partner = Partner::create(Partner::normalizeBilingualData([
            'type' => PartnerType::TourismCompany->value,
            'name' => 'شركة النيل',
            'name_en' => 'Nile Company',
            'status' => 'active',
        ]));

        Trip::create(Trip::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name' => 'رحلة الأهرامات',
            'name_en' => 'Pyramids Tour',
            'type' => TripType::DailyTour->value,
            'destination' => 'الجيزة',
            'destination_en' => 'Giza',
            'description' => 'وصف عربي',
            'description_en' => null,
            'duration' => '8 ساعات',
            'adult_price' => 100,
            'max_group_size' => 10,
            'status' => TripStatus::Published->value,
            'published_at' => now(),
        ]));

        $english = $this->getJson('/api/v1/customer/tours?lang=en&q=Pyramids');
        $english->assertOk();
        $english->assertJsonFragment(['name' => 'Pyramids Tour']);
        $this->assertStringNotContainsString('رحلة الأهرامات', $english->getContent());

        $arabicFallback = $this->getJson('/api/v1/customer/tours?lang=en&q=رحلة');
        $arabicFallback->assertOk();
        $arabicFallback->assertJsonFragment(['name' => 'Pyramids Tour']);

        $arabic = $this->getJson('/api/v1/customer/tours?lang=ar&q=الأهرامات');
        $arabic->assertOk();
        $arabic->assertJsonFragment(['name' => 'رحلة الأهرامات']);
    }
}
