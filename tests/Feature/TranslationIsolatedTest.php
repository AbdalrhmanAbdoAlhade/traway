<?php

namespace Tests\Feature;

use App\Enums\PartnerType;
use App\Enums\RequestStatus;
use App\Enums\TripStatus;
use App\Enums\TripType;
use App\Http\Requests\Customer\StoreCustomerTravelerRequest;
use App\Http\Requests\Hotel\StoreRoomTypeRequest;
use App\Http\Requests\PartnerRequest\StorePartnerRequestRequest;
use App\Http\Requests\Trip\StoreTripRequest;
use App\Http\Requests\Trip\UpdateTripRequest;
use App\Http\Requests\Visa\StoreVisaOfferingRequest;
use App\Http\Resources\Admin\VisaCountryResource;
use App\Http\Resources\CompanyProfileResource;
use App\Http\Resources\HotelProfileResource;
use App\Http\Resources\RoomTypeResource;
use App\Http\Resources\TripResource;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\CustomerTraveler;
use App\Models\HotelProfile;
use App\Models\Partner;
use App\Models\PartnerRequest;
use App\Models\RoomType;
use App\Models\Trip;
use App\Models\User;
use App\Models\VisaCountry;
use App\Models\VisaOfferingDocument;
use App\Models\VisaType;
use App\Models\VisaTypeDocument;
use App\Services\AccountActivationService;
use App\Services\Admin\VisaCatalogService;
use App\Services\CompanyProfileService;
use App\Services\Customer\CustomerTravelerService;
use App\Services\ActivityLogger;
use App\Services\HotelProfileService;
use App\Services\PartnerRequestService;
use App\Services\TripService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * اختبارات ترجمة معزولة: تبني الجداول يدويًا داخل SQLite :memory:
 * ولا تعتمد على أي Migration في المشروع.
 */
class TranslationIsolatedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->buildSchema();
        app()->setLocale('ar');
    }

    // ===================== Trip =====================

    public function test_trip_create_read_update_and_legacy_compatibility(): void
    {
        $partner = $this->makePartner();
        $user = $this->makeUser($partner->id);
        $service = new TripService(new ActivityLogger());

        $trip = Trip::create(Trip::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name' => 'رحلة الأهرامات',
            'name_en' => 'Pyramids Tour',
            'type' => TripType::DailyTour->value,
            'destination' => 'الجيزة',
            'destination_en' => 'Giza',
            'description' => 'وصف عربي',
            'duration' => '8 ساعات',
            'adult_price' => 100,
            'max_group_size' => 10,
            'status' => TripStatus::Published->value,
        ]));

        $this->assertSame('رحلة الأهرامات', $trip->name_ar);
        $this->assertSame('Pyramids Tour', $trip->name_en);
        $this->assertSame('رحلة الأهرامات', $trip->name, 'Legacy name stays Arabic.');

        app()->setLocale('en');
        $this->assertSame('Pyramids Tour', $trip->name);
        $this->assertSame('Giza', $trip->destination);
        $this->assertSame('وصف عربي', $trip->description, 'English empty, so Arabic fallback.');
        $this->assertSame(['ar' => 'رحلة الأهرامات', 'en' => 'Pyramids Tour'], $trip->name_i18n);

        // partial update: English only must not touch Arabic
        $trip = $service->update($user, $trip, ['name_en' => 'Pyramids Deluxe']);
        $this->assertSame('Pyramids Deluxe', $trip->name_en);
        $this->assertSame('رحلة الأهرامات', $trip->name_ar);
        $this->assertSame('رحلة الأهرامات', $trip->getRawOriginal('name'), 'Legacy column unchanged.');

        // partial update: Arabic only must not touch English
        $trip = $service->update($user, $trip, ['name_ar' => 'رحلة جديدة']);
        $this->assertSame('رحلة جديدة', $trip->name_ar);
        $this->assertSame('Pyramids Deluxe', $trip->name_en);
        $this->assertSame('رحلة جديدة', $trip->getRawOriginal('name'), 'Legacy column follows Arabic.');

        // legacy field still supported
        $trip = $service->update($user, $trip, ['name' => 'اسم قديم']);
        $this->assertSame('اسم قديم', $trip->name_ar);
        $this->assertSame('Pyramids Deluxe', $trip->name_en);

        // empty legacy value must not erase an existing translation
        $trip = $service->update($user, $trip, ['destination' => '', 'destination_en' => 'Giza']);
        $this->assertSame('الجيزة', $trip->destination_ar);

        // fallback chain: requested -> ar -> en
        app()->setLocale('ar');
        $trip->name_ar = null;
        $trip->save();
        $this->assertSame('Pyramids Deluxe', $trip->fresh()->name);

        app()->setLocale('en');
        $trip->name_en = null;
        $trip->save();
        $this->assertNull($trip->fresh()->name);
    }

    public function test_trip_resource_returns_locale_string_or_admin_i18n(): void
    {
        $trip = $this->makeTrip();
        $trip->load(['images', 'departures', 'itineraries']);

        app()->setLocale('en');
        $request = Request::create('/api/v1/customer/tours/1');
        $this->app->instance('request', $request);

        $array = (new TripResource($trip))->resolve($request);
        $this->assertSame('Pyramids Tour', $array['name']);
        $this->assertArrayNotHasKey('name_i18n', $array);

        app()->setLocale('ar');
        $adminRequest = Request::create('/api/v1/admin/trips/1');
        $adminRequest->attributes->set('is_admin_request', true);
        $this->app->instance('request', $adminRequest);

        $admin = (new TripResource($trip))->resolve($adminRequest);
        $this->assertSame(['ar' => 'رحلة الأهرامات', 'en' => 'Pyramids Tour'], $admin['name']);
        $this->assertSame(['ar' => 'رحلة الأهرامات', 'en' => 'Pyramids Tour'], $admin['name_i18n']);
        $this->assertSame(['ar' => 'الجيزة', 'en' => 'Giza'], $admin['destination_i18n']);
    }

    // ===================== RoomType =====================

    public function test_room_type_supports_arabic_only_and_partial_update(): void
    {
        $partner = $this->makePartner();

        $room = RoomType::create(RoomType::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name_ar' => 'جناح',
            'bed_type_ar' => 'سرير كينج',
            'base_price' => 500,
            'max_adults' => 2,
            'total_rooms' => 5,
        ]));

        $this->assertNull($room->name_en);

        app()->setLocale('en');
        $this->assertSame('جناح', $room->name, 'English empty, so Arabic fallback.');
        $this->assertSame('سرير كينج', $room->bed_type);

        $room->update(RoomType::normalizeBilingualData(['name_en' => 'Suite']));
        $room->refresh();

        $this->assertSame('Suite', $room->name_en);
        $this->assertSame('جناح', $room->name_ar);

        app()->setLocale('en');
        $resource = (new RoomTypeResource($room))->toArray($this->asAdminRequest('/api/v1/admin/room-types'));
        $this->assertSame('Suite', $resource['name']);
        $this->assertSame(['ar' => 'جناح', 'en' => 'Suite'], $resource['name_i18n']);
        $this->assertSame(['ar' => 'سرير كينج', 'en' => null], $resource['bed_type_i18n']);

        // legacy name only -> Arabic column
        $legacy = RoomType::create(RoomType::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name' => 'غرفة قديمة',
            'base_price' => 100,
            'max_adults' => 1,
            'total_rooms' => 1,
        ]));

        $this->assertSame('غرفة قديمة', $legacy->name_ar);
        $this->assertNull($legacy->name_en);
    }

    // ===================== HotelProfile =====================

    public function test_hotel_profile_keeps_other_language_on_partial_update(): void
    {
        $partner = $this->makePartner(PartnerType::Hotel);
        $user = $this->makeUser($partner->id);
        $service = new HotelProfileService(new ActivityLogger());

        $profile = HotelProfile::create([
            'partner_id' => $partner->id,
            'name_ar' => 'فندق النيل',
            'name_en' => 'Nile Hotel',
            'city_ar' => 'القاهرة',
            'city_en' => 'Cairo',
            'address_ar' => 'شارع النيل',
            'address_en' => 'Nile Street',
            'description_ar' => 'وصف',
            'description_en' => 'Description',
            'cancellation_policy_ar' => 'سياسة',
            'cancellation_policy_en' => 'Policy',
            'amenities' => ['pool', 'free_wifi'],
            'star_rating' => 5,
        ]);

        $profile = $service->update($user, ['city_en' => 'New Cairo']);

        $this->assertSame('New Cairo', $profile->city_en);
        $this->assertSame('القاهرة', $profile->city_ar);
        $this->assertSame('فندق النيل', $profile->name_ar);
        $this->assertSame('Nile Hotel', $profile->name_en);

        app()->setLocale('en');
        $resource = (new HotelProfileResource($profile->load('images')))
            ->toArray($this->asAdminRequest('/api/v1/admin/hotels'));
        $this->assertSame('Nile Hotel', $resource['name']);
        $this->assertSame('New Cairo', $resource['city']);
        $this->assertSame(['ar' => 'سياسة', 'en' => 'Policy'], $resource['cancellation_policy_i18n']);
    }

    // ===================== CompanyProfile =====================

    public function test_company_profile_about_updates_one_language_only(): void
    {
        $partner = $this->makePartner();
        $user = $this->makeUser($partner->id);
        $service = new CompanyProfileService(new ActivityLogger());

        $profile = CompanyProfile::create([
            'partner_id' => $partner->id,
            'about' => 'نبذة عربية',
            'about_ar' => 'نبذة عربية',
            'about_en' => 'English about',
        ]);

        $profile = $service->update($user, ['about_en' => 'Updated English about']);

        $this->assertSame('Updated English about', $profile->about_en);
        $this->assertSame('نبذة عربية', $profile->about_ar);
        $this->assertSame('نبذة عربية', $profile->about);

        $legacy = CompanyProfile::create(['partner_id' => $partner->id]);
        $legacy->update(CompanyProfile::normalizeBilingualData(['about' => 'نص قديم']));
        $legacy->refresh();

        $this->assertSame('نص قديم', $legacy->about_ar);
        $this->assertNull($legacy->about_en);
    }

    // ===================== Visa catalog =====================

    public function test_visa_country_type_and_documents_are_bilingual(): void
    {
        $catalog = new VisaCatalogService();

        $country = $catalog->addCountry(['code' => 'TR', 'name' => 'تركيا', 'name_en' => 'Turkey']);
        $this->assertSame('تركيا', $country->name_ar);
        $this->assertSame('Turkey', $country->name_en);

        $type = $catalog->addType($country, [
            'name_ar' => 'تأشيرة سياحية',
            'name_en' => 'Tourist visa',
            'price' => 100,
            'stay_days' => 30,
            'processing_days_min' => 3,
            'processing_days_max' => 5,
            'entries' => 'single',
            'is_active' => true,
        ]);

        $type = $catalog->updateType($type, ['name_en' => 'Tourist visa (updated)']);
        $this->assertSame('تأشيرة سياحية', $type->name_ar);
        $this->assertSame('Tourist visa (updated)', $type->name_en);

        $document = $catalog->addDocument($type, ['name_ar' => 'صورة شخصية', 'format' => 'JPG']);
        $this->assertSame('صورة شخصية', $document->name_ar);
        $this->assertNull($document->name_en);

        $offeringDocument = VisaOfferingDocument::create(
            VisaOfferingDocument::normalizeBilingualData([
                'name_ar' => 'جواز السفر',
                'name_en' => 'Passport',
                'format' => 'PDF',
            ])
        );
        $this->assertSame('جواز السفر', $offeringDocument->name_ar);
        $this->assertSame('Passport', $offeringDocument->name_en);

        // locale reads + fallback
        app()->setLocale('en');
        $this->assertSame('Turkey', $country->name);
        $this->assertSame('Tourist visa (updated)', $type->name);
        $this->assertSame('صورة شخصية', $document->name, 'No English, so Arabic fallback.');
        $this->assertSame('Passport', $offeringDocument->name);
        $this->assertStringContainsString('Stay: 30 days', $type->summary());
        $this->assertSame('Multiple entry', (function () {
            $t = new VisaType(['entries' => 'multiple']);
            return $t->summary();
        })());

        app()->setLocale('ar');
        $this->assertSame('تركيا', $country->name);
        $this->assertStringContainsString('الإقامة: 30 يوم', $type->summary());

        app()->setLocale('en');
        $resource = (new VisaCountryResource($country))->toArray(Request::create('/x'));
        $this->assertSame('Turkey', $resource['name']);
        $this->assertSame(['ar' => 'تركيا', 'en' => 'Turkey'], $resource['name_i18n']);

        $listed = collect($catalog->countries())->firstWhere('code', 'TR');
        $this->assertSame('Turkey', $listed['name']);
        $this->assertSame(['ar' => 'تركيا', 'en' => 'Turkey'], $listed['name_i18n']);
    }

    // ===================== CustomerTraveler =====================

    public function test_customer_traveler_full_name_and_translations_stay_compatible(): void
    {
        $customer = $this->makeCustomer();
        $service = new CustomerTravelerService();

        $traveler = $service->create($customer, [
            'full_name' => 'أحمد علي',
            'id_type' => 'national_id',
            'id_number' => '1234567890',
        ]);

        $this->assertSame('أحمد علي', $traveler->name_ar, 'Legacy full_name becomes Arabic.');
        $this->assertSame('أحمد علي', $traveler->full_name);
        $this->assertNull($traveler->name_en);

        $traveler = $service->update($customer, $traveler->id, ['name_en' => 'Ahmed Ali']);
        $this->assertSame('Ahmed Ali', $traveler->name_en);
        $this->assertSame('أحمد علي', $traveler->name_ar);
        $this->assertSame('أحمد علي', $traveler->full_name);

        // changing full_name must not overwrite translations
        $traveler = $service->update($customer, $traveler->id, ['full_name' => 'اسم آخر']);
        $this->assertSame('اسم آخر', $traveler->full_name);
        $this->assertSame('أحمد علي', $traveler->name_ar);
        $this->assertSame('Ahmed Ali', $traveler->name_en);

        app()->setLocale('en');
        $formatted = $service->format($traveler);
        $this->assertSame('Ahmed Ali', $formatted['display_name']);
        $this->assertSame('Passport', (function () use ($service, $customer, $traveler) {
            $other = $service->create($customer, [
                'name_en' => 'Sara',
                'id_type' => 'passport',
                'id_number' => 'P-999',
            ]);
            return $other->id_type->label();
        })());
        $formatted = $service->format($traveler);
        $this->assertSame(['ar' => 'أحمد علي', 'en' => 'Ahmed Ali'], $formatted['name_i18n']);
        $this->assertSame('National ID', $formatted['id_type_label']);

        app()->setLocale('ar');
        $formatted = $service->format($traveler);
        $this->assertSame('بطاقة وطنية', $formatted['id_type_label']);
    }

    // ===================== Partner request approval =====================

    public function test_partner_request_approval_creates_partner_with_correct_language(): void
    {
        $admin = $this->makeUser(null, 'admin');
        $activation = new class extends AccountActivationService {
            public function sendInvitation(User $user): void
            {
                // no-op in isolation
            }
        };
        $service = new PartnerRequestService($activation);

        $arabicRequest = $this->makePartnerRequest([
            'type' => PartnerType::TourismCompany->value,
            'business_name' => 'شركة النيل',
            'city' => 'القاهرة',
            'contact_name' => 'مالك الشركة',
            'email' => 'owner-ar@example.com',
        ]);

        $service->approve($arabicRequest, $admin);
        $partner = $arabicRequest->fresh()->partner;

        $this->assertSame('شركة النيل', $partner->name);
        $this->assertSame('شركة النيل', $partner->name_ar);
        $this->assertNull($partner->name_en);
        $this->assertSame('القاهرة', $partner->city_ar);

        $englishRequest = $this->makePartnerRequest([
            'type' => PartnerType::Hotel->value,
            'business_name' => 'Nile Hotel',
            'city' => 'Cairo',
            'contact_name' => 'Owner',
            'email' => 'owner-en@example.com',
        ]);

        $service->approve($englishRequest, $admin);
        $englishPartner = $englishRequest->fresh()->partner;

        $this->assertSame('Nile Hotel', $englishPartner->name);
        $this->assertSame('Nile Hotel', $englishPartner->name_en);
        $this->assertNull($englishPartner->name_ar);
        $this->assertSame('Cairo', $englishPartner->city_en);
        $this->assertNull($englishPartner->city_ar);
    }

    public function test_partner_request_approval_uses_explicit_language_fields(): void
    {
        $admin = $this->makeUser(null, 'admin');
        $service = new PartnerRequestService($this->noopActivation());

        $request = $this->makePartnerRequest([
            'type' => PartnerType::TourismCompany->value,
            'business_name' => 'Nile Company',
            'business_name_ar' => 'شركة النيل',
            'business_name_en' => 'Nile Company',
            'city' => 'القاهرة',
            'city_ar' => 'القاهرة',
            'city_en' => 'Cairo',
            'contact_name' => 'Owner',
            'email' => 'explicit-owner@example.com',
        ]);

        $service->approve($request, $admin);
        $partner = $request->fresh()->partner;

        $this->assertSame('شركة النيل', $partner->name_ar, 'Explicit Arabic is used, no guessing.');
        $this->assertSame('Nile Company', $partner->name_en);
        $this->assertSame('القاهرة', $partner->city_ar);
        $this->assertSame('Cairo', $partner->city_en);
        $this->assertSame('شركة النيل', $partner->name);
    }

    // ===================== Partner request registration =====================

    public function test_partner_request_registration_accepts_legacy_and_explicit_languages(): void
    {
        $rules = (new StorePartnerRequestRequest())->rules();

        $base = [
            'type' => PartnerType::TourismCompany->value,
            'contact_name' => 'Owner',
            'phone' => '01000000000',
            'cover_image' => UploadedFile::fake()->create('cover.jpg', 100, 'image/jpeg'),
            'documents' => [
                'commercial_register' => UploadedFile::fake()->create('cr.pdf', 100, 'application/pdf'),
                'tax_card' => UploadedFile::fake()->create('tax.pdf', 100, 'application/pdf'),
            ],
            'accept_terms' => '1',
        ];

        $legacy = Validator::make($base + [
            'email' => 'legacy@example.com',
            'business_name' => 'شركة قديمة',
            'city' => 'القاهرة',
        ], $rules);
        $this->assertTrue($legacy->passes(), (string) $legacy->errors());

        $explicit = Validator::make($base + [
            'email' => 'explicit@example.com',
            'business_name_ar' => 'شركة النيل',
            'business_name_en' => 'Nile Company',
            'city_ar' => 'القاهرة',
            'city_en' => 'Cairo',
        ], $rules);
        $this->assertTrue($explicit->passes(), (string) $explicit->errors());

        $englishOnly = Validator::make($base + [
            'email' => 'english@example.com',
            'business_name_en' => 'Nile Company',
            'city_en' => 'Cairo',
        ], $rules);
        $this->assertTrue($englishOnly->passes(), (string) $englishOnly->errors());

        $missing = Validator::make($base + ['email' => 'missing@example.com'], $rules);
        $this->assertTrue($missing->errors()->has('business_name'));
        $this->assertTrue($missing->errors()->has('city'));

        $service = new PartnerRequestService($this->noopActivation());

        $stored = $service->submit([
            'type' => PartnerType::TourismCompany->value,
            'business_name_ar' => 'شركة النيل',
            'business_name_en' => 'Nile Company',
            'city_ar' => 'القاهرة',
            'city_en' => 'Cairo',
            'contact_name' => 'Owner',
            'phone' => '01000000000',
            'email' => 'explicit@example.com',
        ], [], null);

        $this->assertSame('شركة النيل', $stored->business_name, 'Legacy column keeps Arabic.');
        $this->assertSame('شركة النيل', $stored->business_name_ar);
        $this->assertSame('Nile Company', $stored->business_name_en);
        $this->assertSame('القاهرة', $stored->city_ar);
        $this->assertSame('Cairo', $stored->city_en);

        $legacyStored = $service->submit([
            'type' => PartnerType::TourismCompany->value,
            'business_name' => 'شركة قديمة',
            'city' => 'الإسكندرية',
            'contact_name' => 'Owner',
            'phone' => '01000000000',
            'email' => 'legacy@example.com',
        ], [], null);

        $this->assertSame('شركة قديمة', $legacyStored->business_name);
        $this->assertSame('شركة قديمة', $legacyStored->business_name_ar);
        $this->assertNull($legacyStored->business_name_en);
        $this->assertSame('الإسكندرية', $legacyStored->city_ar);
    }

    public function test_resources_show_i18n_only_to_admin(): void
    {
        $partner = $this->makePartner(PartnerType::Hotel);

        $room = RoomType::create(RoomType::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name_ar' => 'جناح',
            'name_en' => 'Suite',
            'base_price' => 500,
            'max_adults' => 2,
            'total_rooms' => 5,
        ]));

        $profile = HotelProfile::create([
            'partner_id' => $partner->id,
            'name_ar' => 'فندق النيل',
            'name_en' => 'Nile Hotel',
            'city_ar' => 'القاهرة',
            'city_en' => 'Cairo',
        ]);

        $company = CompanyProfile::create([
            'partner_id' => $partner->id,
            'about_ar' => 'نبذة',
            'about_en' => 'About',
        ]);

        app()->setLocale('en');
        $public = $this->asPublicRequest('/api/v1/hotel/room-types');

        $roomArray = (new RoomTypeResource($room))->resolve($public);
        $this->assertSame('Suite', $roomArray['name']);
        $this->assertArrayNotHasKey('name_i18n', $roomArray);

        $hotelArray = (new HotelProfileResource($profile))->resolve($public);
        $this->assertSame('Nile Hotel', $hotelArray['name']);
        $this->assertSame('Cairo', $hotelArray['city']);
        $this->assertArrayNotHasKey('name_i18n', $hotelArray);
        $this->assertArrayNotHasKey('city_i18n', $hotelArray);
        $this->assertArrayNotHasKey('cancellation_policy_i18n', $hotelArray);

        $companyArray = (new CompanyProfileResource($company))->resolve($public);
        $this->assertArrayNotHasKey('about_i18n', $companyArray);

        $admin = $this->asAdminRequest('/api/v1/admin/room-types');

        $adminRoom = (new RoomTypeResource($room))->resolve($admin);
        $this->assertSame(['ar' => 'جناح', 'en' => 'Suite'], $adminRoom['name_i18n']);

        $adminHotel = (new HotelProfileResource($profile))->resolve($admin);
        $this->assertSame('Nile Hotel', $adminHotel['name']);
        $this->assertSame(['ar' => 'فندق النيل', 'en' => 'Nile Hotel'], $adminHotel['name_i18n']);
        $this->assertSame(['ar' => 'القاهرة', 'en' => 'Cairo'], $adminHotel['city_i18n']);

        $adminCompany = (new CompanyProfileResource($company))->resolve($admin);
        $this->assertSame(['ar' => 'نبذة', 'en' => 'About'], $adminCompany['about_i18n']);
    }

    // ===================== Request validation =====================

    public function test_trip_requests_accept_one_language_and_update_needs_no_full_payload(): void
    {
        $storeRules = (new StoreTripRequest())->rules();

        $englishOnly = Validator::make([
            'name_en' => 'English only',
            'destination_en' => 'Giza',
            'type' => 'daily_tour',
            'duration' => '8 hours',
            'adult_price' => 100,
            'max_group_size' => 10,
            'images' => [],
            'departures' => [],
        ], $storeRules);

        $this->assertFalse($englishOnly->errors()->has('name'));
        $this->assertFalse($englishOnly->errors()->has('name_ar'));
        $this->assertFalse($englishOnly->errors()->has('destination'));
        $this->assertFalse($englishOnly->errors()->has('destination_ar'));

        $arabicOnly = Validator::make([
            'name_ar' => 'رحلة',
            'destination_ar' => 'الجيزة',
            'type' => 'daily_tour',
            'duration' => '8 ساعات',
            'adult_price' => 100,
            'max_group_size' => 10,
            'images' => [],
            'departures' => [],
        ], $storeRules);

        $this->assertFalse($arabicOnly->errors()->has('name'));
        $this->assertFalse($arabicOnly->errors()->has('name_ar'));

        $updateRules = (new UpdateTripRequest(['name_en' => 'Only English']))->rules();

        $update = Validator::make([
            'name_en' => 'Only English',
            'destination_en' => 'Giza',
            'type' => 'daily_tour',
            'duration' => '8 hours',
            'adult_price' => 100,
            'max_group_size' => 10,
        ], $updateRules);

        $this->assertTrue($update->passes(), (string) $update->errors());
    }

    public function test_room_traveler_and_visa_document_rules_accept_partial_languages(): void
    {
        $room = Validator::make([
            'name_ar' => 'جناح',
            'max_adults' => 2,
            'total_rooms' => 3,
            'base_price' => 200,
        ], (new StoreRoomTypeRequest())->rules());

        $this->assertTrue($room->passes(), (string) $room->errors());

        $traveler = Validator::make([
            'name_en' => 'Ahmed',
            'id_type' => 'passport',
            'id_number' => 'P-123456',
        ], (new StoreCustomerTravelerRequest())->rules());

        $this->assertTrue($traveler->passes(), (string) $traveler->errors());

        $offeringRules = array_filter(
            (new StoreVisaOfferingRequest())->rules(),
            fn ($key) => str_starts_with($key, 'documents'),
            ARRAY_FILTER_USE_KEY
        );

        $documents = Validator::make([
            'documents' => [
                ['name_ar' => 'صورة جواز السفر', 'format' => 'PDF'],
                ['name_en' => 'Personal photo', 'format' => 'JPG'],
            ],
        ], $offeringRules);

        $this->assertTrue($documents->passes(), (string) $documents->errors());
    }

    // ===================== Helpers =====================

    private function asAdminRequest(string $uri): Request
    {
        $request = Request::create($uri);
        $request->attributes->set('is_admin_request', true);
        $this->app->instance('request', $request);

        return $request;
    }

    private function asPublicRequest(string $uri = '/'): Request
    {
        $request = Request::create($uri);
        $this->app->instance('request', $request);

        return $request;
    }

    private function noopActivation(): AccountActivationService
    {
        return new class extends AccountActivationService {
            public function sendInvitation(User $user): void
            {
                // no-op in isolation
            }
        };
    }

    private function makePartner(PartnerType $type = PartnerType::TourismCompany): Partner
    {
        return Partner::create(Partner::normalizeBilingualData([
            'type' => $type->value,
            'name' => 'شركة النيل',
            'name_en' => 'Nile Company',
            'city' => 'القاهرة',
            'city_en' => 'Cairo',
            'status' => 'active',
            'commission_rate' => 10,
        ]));
    }

    private function makeUser(?int $partnerId, string $role = 'company_owner'): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Test User',
            'email' => 'user' . fake()->unique()->numberBetween(1, 99999) . '@example.com',
            'phone' => '01000000000',
            'password' => bcrypt('password'),
            'role' => $role,
            'partner_id' => $partnerId,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function makeTrip(): Trip
    {
        $partner = $this->makePartner();

        return Trip::create(Trip::normalizeBilingualData([
            'partner_id' => $partner->id,
            'name' => 'رحلة الأهرامات',
            'name_en' => 'Pyramids Tour',
            'type' => TripType::DailyTour->value,
            'destination' => 'الجيزة',
            'destination_en' => 'Giza',
            'description' => 'وصف عربي',
            'duration' => '8 ساعات',
            'adult_price' => 100,
            'max_group_size' => 10,
            'status' => TripStatus::Published->value,
        ]));
    }

    private function makeCustomer(): Customer
    {
        return Customer::create([
            'name' => 'عميل',
            'email' => 'customer' . fake()->unique()->numberBetween(1, 99999) . '@example.com',
            'phone' => '01100000000',
            'status' => 'active',
            'locale' => 'ar',
            'password' => 'secret',
        ]);
    }

    private function makePartnerRequest(array $attributes): PartnerRequest
    {
        return PartnerRequest::create([
            'request_number' => 'P-' . fake()->unique()->numberBetween(1000, 9999),
            'status' => RequestStatus::Pending->value,
            'accepted_terms_at' => now(),
            ...$attributes,
        ]);
    }

    private function buildSchema(): void
    {
        $tables = [
            'partner_request_documents', 'partner_requests', 'customer_travelers', 'customers',
            'visa_offering_documents', 'visa_offerings', 'visa_type_documents', 'visa_types',
            'visa_countries', 'company_documents', 'company_profiles', 'hotel_images',
            'hotel_profiles', 'room_types', 'trip_itineraries', 'trip_departures', 'trip_images',
            'trips', 'activities', 'users', 'partners',
        ];

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('partners', function (Blueprint $t) {
            $t->id();
            $t->string('type')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('city')->nullable();
            $t->string('city_ar')->nullable();
            $t->string('city_en')->nullable();
            $t->string('cover_image_path')->nullable();
            $t->string('status')->default('active');
            $t->decimal('commission_rate', 5, 2)->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('password')->nullable();
            $t->string('role')->nullable();
            $t->string('employee_type')->nullable();
            $t->unsignedBigInteger('employee_role_id')->nullable();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->text('permissions')->nullable();
            $t->string('status')->nullable();
            $t->string('preferred_locale')->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('module')->nullable();
            $t->string('action')->nullable();
            $t->text('description')->nullable();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->timestamps();
        });

        Schema::create('trips', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('type')->nullable();
            $t->string('destination')->nullable();
            $t->string('destination_ar')->nullable();
            $t->string('destination_en')->nullable();
            $t->string('region')->nullable();
            $t->string('duration')->nullable();
            $t->string('meeting_time')->nullable();
            $t->string('meeting_time_ar')->nullable();
            $t->string('meeting_time_en')->nullable();
            $t->integer('free_cancellation_hours')->nullable();
            $t->text('description')->nullable();
            $t->text('description_ar')->nullable();
            $t->text('description_en')->nullable();
            $t->decimal('adult_price', 10, 2)->nullable();
            $t->decimal('child_price', 10, 2)->nullable();
            $t->integer('max_group_size')->nullable();
            $t->decimal('commission_rate', 5, 2)->nullable();
            $t->text('inclusions')->nullable();
            $t->decimal('rating', 3, 2)->nullable();
            $t->integer('reviews_count')->nullable();
            $t->text('guide_languages')->nullable();
            $t->boolean('is_featured')->nullable();
            $t->string('status')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('trip_images', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('trip_id');
            $t->string('path')->nullable();
            $t->boolean('is_cover')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('trip_departures', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('trip_id');
            $t->date('date')->nullable();
            $t->string('time')->nullable();
            $t->string('location')->nullable();
            $t->integer('seats_total')->nullable();
            $t->integer('seats_booked')->default(0);
            $t->string('status')->nullable();
            $t->timestamps();
        });

        Schema::create('trip_itineraries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('trip_id');
            $t->integer('day')->nullable();
            $t->string('time')->nullable();
            $t->string('title')->nullable();
            $t->text('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('room_types', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('bed_type')->nullable();
            $t->string('bed_type_ar')->nullable();
            $t->string('bed_type_en')->nullable();
            $t->integer('area_sqm')->nullable();
            $t->integer('max_adults')->nullable();
            $t->integer('max_children')->nullable();
            $t->integer('total_rooms')->nullable();
            $t->decimal('base_price', 10, 2)->nullable();
            $t->boolean('breakfast_included')->default(false);
            $t->string('image_path')->nullable();
            $t->boolean('is_published')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('hotel_profiles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->integer('star_rating')->nullable();
            $t->string('city')->nullable();
            $t->string('city_ar')->nullable();
            $t->string('city_en')->nullable();
            $t->string('address')->nullable();
            $t->string('address_ar')->nullable();
            $t->string('address_en')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('check_in_time')->nullable();
            $t->string('check_out_time')->nullable();
            $t->string('reception_phone')->nullable();
            $t->text('description')->nullable();
            $t->text('description_ar')->nullable();
            $t->text('description_en')->nullable();
            $t->text('cancellation_policy')->nullable();
            $t->text('cancellation_policy_ar')->nullable();
            $t->text('cancellation_policy_en')->nullable();
            $t->text('amenities')->nullable();
            $t->boolean('is_published')->default(false);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('hotel_images', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_id');
            $t->string('path')->nullable();
            $t->boolean('is_cover')->default(false);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('company_profiles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->string('logo_path')->nullable();
            $t->string('license_number')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->text('about')->nullable();
            $t->text('about_ar')->nullable();
            $t->text('about_en')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('account_name')->nullable();
            $t->string('iban')->nullable();
            $t->string('currency')->nullable();
            $t->timestamps();
        });

        Schema::create('company_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_profile_id');
            $t->string('type')->nullable();
            $t->string('file_path')->nullable();
            $t->string('original_name')->nullable();
            $t->timestamps();
        });

        Schema::create('visa_countries', function (Blueprint $t) {
            $t->id();
            $t->string('code')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('region')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('responsible_partner_id')->nullable();
            $t->string('image_path')->nullable();
            $t->timestamps();
        });

        Schema::create('visa_types', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('visa_country_id')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('code')->nullable();
            $t->decimal('price', 10, 2)->nullable();
            $t->integer('stay_days')->nullable();
            $t->integer('processing_days_min')->nullable();
            $t->integer('processing_days_max')->nullable();
            $t->string('entries')->nullable();
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('visa_type_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('visa_type_id')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('code')->nullable();
            $t->string('format')->nullable();
            $t->boolean('is_required')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('visa_offerings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('visa_type_id')->nullable();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->decimal('price', 10, 2)->nullable();
            $t->integer('processing_days_min')->nullable();
            $t->integer('processing_days_max')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('visa_offering_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('visa_offering_id')->nullable();
            $t->string('name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('code')->nullable();
            $t->string('format')->nullable();
            $t->boolean('is_required')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('password')->nullable();
            $t->string('status')->nullable();
            $t->string('locale')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('customer_travelers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->string('full_name')->nullable();
            $t->string('name_ar')->nullable();
            $t->string('name_en')->nullable();
            $t->string('id_type')->nullable();
            $t->string('id_number')->nullable();
            $t->string('nationality')->nullable();
            $t->string('gender')->nullable();
            $t->date('birth_date')->nullable();
            $t->string('relationship')->nullable();
            $t->string('passport_number')->nullable();
            $t->string('passport_issuer')->nullable();
            $t->date('passport_issue_date')->nullable();
            $t->date('passport_expiry_date')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('photo_path')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_primary')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('partner_requests', function (Blueprint $t) {
            $t->id();
            $t->string('request_number')->nullable();
            $t->string('type')->nullable();
            $t->string('business_name')->nullable();
            $t->string('business_name_ar')->nullable();
            $t->string('business_name_en')->nullable();
            $t->string('cover_image_path')->nullable();
            $t->string('city')->nullable();
            $t->string('city_ar')->nullable();
            $t->string('city_en')->nullable();
            $t->string('contact_name')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('status')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->unsignedBigInteger('partner_id')->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('accepted_terms_at')->nullable();
            $t->timestamps();
        });

        Schema::create('partner_request_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('partner_request_id');
            $t->string('type')->nullable();
            $t->string('file_path')->nullable();
            $t->string('original_name')->nullable();
            $t->timestamps();
        });
    }
}
