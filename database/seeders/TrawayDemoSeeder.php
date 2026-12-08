<?php

namespace Database\Seeders;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\CustomerGender;
use App\Enums\EmployeeRoleType;
use App\Enums\EsimOrderStatus;
use App\Enums\FavoriteType;
use App\Enums\FlightBookingStatus;
use App\Enums\HotelBookingStatus;
use App\Enums\PartnerType;
use App\Enums\RequestStatus;
use App\Enums\RoomRateStatus;
use App\Enums\RoomStatus;
use App\Enums\SupportReplySenderType;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use App\Enums\TravelerIdType;
use App\Enums\TravelerRelationship;
use App\Enums\TripStatus;
use App\Enums\TripType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VisaDocumentStatus;
use App\Enums\VisaRequestStatus;
use App\Enums\VisaType as VisaTypeEnum;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\CompanyDocument;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\CustomerTraveler;
use App\Models\CustomerDocument;
use App\Models\EmployeeRole;
use App\Models\EsimOrder;
use App\Models\EsimPackage;
use App\Models\EsimSetting;
use App\Models\Favorite;
use App\Models\FeaturedPackage;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\HotelImage;
use App\Models\HotelProfile;
use App\Models\Partner;
use App\Models\PartnerDocument;
use App\Models\PartnerPayout;
use App\Models\PartnerRequest;
use App\Models\PartnerRequestDocument;
use App\Models\PlatformSetting;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Models\ReferenceCounter;
use App\Models\Room;
use App\Models\RoomRate;
use App\Models\RoomType;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\Trip;
use App\Models\TripDeparture;
use App\Models\TripImage;
use App\Models\TripItinerary;
use App\Models\User;
use App\Models\VisaCountry;
use App\Models\VisaDocument;
use App\Models\VisaRequest;
use App\Models\VisaType;
use App\Models\VisaTypeDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات تجريبية كاملة لتشغيل الـ Frontend والـ Mobile App.
 *
 * الحسابات التجريبية كلها تستخدم كلمة المرور: password
 *
 * التشغيل:
 *   php artisan migrate:fresh --seed
 * أو:
 *   php artisan db:seed
 *
 * الكود يستخدم مفاتيح ثابتة قدر الإمكان، لذلك يمكن تشغيله أكثر من مرة بدون
 * إنشاء نسخ مكررة للحسابات والبيانات الأساسية.
 */
class TrawayDemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        DB::transaction(function (): void {
            $users = $this->seedUsersAndPartners();
            $this->seedSystemRoles($users['admin']);
            $this->seedPartnerRoles($users['company'], $users['companyOwner']);
            $this->seedHotelPartnerRoles($users['hotel'], $users['hotelOwner']);

            $trips = $this->seedTrips($users['company']);
            $hotel = $this->seedHotel($users['hotel']);
            $customers = $this->seedCustomers();

            $this->seedTravelers($customers);
            $visa = $this->seedVisaCatalog($users['company']);
            $esim = $this->seedEsimCatalog();
            $this->seedBookings($users['company'], $trips, $customers);
            $this->seedHotelBookings($hotel, $customers);
            $this->seedFlightBookings($users['company'], $customers);
            $this->seedVisaRequests($users['company'], $visa, $customers);
            $this->seedEsimOrders($esim, $customers);
            $this->recalculateCustomers($customers);
            $this->seedCustomerExperience($customers, $trips, $hotel, $users['admin']);
            $this->seedOffersAndSettings();
            $this->seedPartnerBackOffice($users, $hotel);
        });

        $this->command?->info('Traway demo data seeded successfully.');
        $this->command?->line('Demo password for all accounts: password');
        $this->command?->line('Admin: admin@traway.com | Customer: ahmed.customer@example.com');
        $this->command?->line('Company: owner@niletours.com | Hotel: owner@nilehotel.com');
    }

    private function seedUsersAndPartners(): array
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@traway.com'],
            [
                'name' => 'أحمد سامي', 'phone' => '+201000000001',
                'password' => self::PASSWORD, 'role' => UserRole::Admin,
                'status' => UserStatus::Active, 'preferred_locale' => 'ar',
                'email_verified_at' => now(),
            ]
        );

        $company = Partner::updateOrCreate(
            ['name' => 'نيل تورز'],
            ['type' => PartnerType::TourismCompany, 'city' => 'القاهرة', 'status' => 'active', 'commission_rate' => 10]
        );
        $companyOwner = User::updateOrCreate(
            ['email' => 'owner@niletours.com'],
            [
                'name' => 'منى عادل', 'phone' => '+201000000002',
                'password' => self::PASSWORD, 'role' => UserRole::CompanyOwner,
                'partner_id' => $company->id, 'status' => UserStatus::Active,
                'preferred_locale' => 'ar', 'email_verified_at' => now(),
            ]
        );

        $hotel = Partner::updateOrCreate(
            ['name' => 'فندق النيل'],
            ['type' => PartnerType::Hotel, 'city' => 'الأقصر', 'status' => 'active', 'commission_rate' => 15]
        );
        $hotelOwner = User::updateOrCreate(
            ['email' => 'owner@nilehotel.com'],
            [
                'name' => 'كريم فؤاد', 'phone' => '+201000000003',
                'password' => self::PASSWORD, 'role' => UserRole::HotelOwner,
                'partner_id' => $hotel->id, 'status' => UserStatus::Active,
                'preferred_locale' => 'ar', 'email_verified_at' => now(),
            ]
        );

        return compact('admin', 'company', 'companyOwner', 'hotel', 'hotelOwner');
    }

    private function seedSystemRoles(User $admin): void
    {
        $roles = [
            ['name' => ['ar' => 'مشرف محتوى', 'en' => 'Content Supervisor'], 'permissions' => ['trips_hotels' => ['view', 'add', 'edit', 'delete'], 'bookings' => ['view', 'approve'], 'visa_catalog' => ['view', 'add', 'edit'], 'customers' => ['view'], 'roles' => ['view']]],
            ['name' => ['ar' => 'المسؤول المالي', 'en' => 'Finance Officer'], 'permissions' => ['finance' => ['view', 'add', 'edit', 'approve', 'export'], 'bookings' => ['view', 'export'], 'partners' => ['view']]],
            ['name' => ['ar' => 'أخصائي دعم العملاء', 'en' => 'Customer Support'], 'permissions' => ['customers' => ['view', 'edit'], 'bookings' => ['view'], 'partners' => ['view']]],
        ];
        foreach ($roles as $role) {
            EmployeeRole::updateOrCreate(
                ['partner_id' => null, 'name->en' => $role['name']['en']],
                [
                    'type'        => EmployeeRoleType::AdminStaff->value,
                    'name'        => $role['name'],
                    'permissions' => $role['permissions'],
                    'is_system'   => true,
                    'created_by'  => $admin->id,
                ]
            );
        }
    }

    private function seedPartnerRoles(Partner $company, User $owner): void
    {
        // نوع الدور partner_staff — مناسب لكل من شركة سياحة وفندق
        $roles = [
            ['ar' => 'محاسب', 'en' => 'Accountant', 'permissions' => ['finance' => ['view', 'export'], 'bookings' => ['view']]],
            ['ar' => 'أخصائي حجوزات', 'en' => 'Booking Specialist', 'permissions' => ['trips' => ['view'], 'bookings' => ['view', 'add', 'edit'], 'visa_requests' => ['view']]],
            ['ar' => 'أخصائي تأشيرات', 'en' => 'Visa Specialist', 'permissions' => ['visa_requests' => ['view', 'add', 'edit'], 'trips' => ['view']]],
        ];
        foreach ($roles as $data) {
            EmployeeRole::updateOrCreate(
                ['partner_id' => $company->id, 'name->en' => $data['en']],
                [
                    'type'        => EmployeeRoleType::PartnerStaff->value,
                    'name'        => ['ar' => $data['ar'], 'en' => $data['en']],
                    'permissions' => $data['permissions'],
                    'is_system'   => false,
                    'created_by'  => $owner->id,
                ]
            );
        }
    }

    private function seedHotelPartnerRoles(Partner $hotel, User $owner): void
    {
        $roles = [
            ['ar' => 'موظف استقبال', 'en' => 'Receptionist', 'permissions' => ['bookings' => ['view', 'add', 'edit'], 'checkin' => ['view', 'edit']]],
            ['ar' => 'مشرف الغرف', 'en' => 'Housekeeping Supervisor', 'permissions' => ['rooms' => ['view'], 'reports' => ['view']]],
        ];
        foreach ($roles as $data) {
            EmployeeRole::updateOrCreate(
                ['partner_id' => $hotel->id, 'name->en' => $data['en']],
                [
                    'type'        => EmployeeRoleType::PartnerStaff->value,
                    'name'        => ['ar' => $data['ar'], 'en' => $data['en']],
                    'permissions' => $data['permissions'],
                    'is_system'   => false,
                    'created_by'  => $owner->id,
                ]
            );
        }
    }

    private function seedTrips(Partner $company): array
    {
        $definitions = [
            ['key' => 'nile-cruise', 'name' => 'رحلة نيلية من الأقصر إلى أسوان', 'type' => TripType::Cultural, 'destination' => 'الأقصر وأسوان', 'region' => 'الصعيد', 'duration' => '4 أيام / 3 ليالٍ', 'meeting_time' => '07:30 صباحًا أمام ميناء الأقصر', 'free_cancellation_hours' => 48, 'adult_price' => 850, 'child_price' => 550, 'description' => 'رحلة نيلية مميزة تشمل المعابد الأثرية والإقامة على متن باخرة فاخرة.', 'inclusions' => ['إقامة كاملة', 'وجبات يومية', 'مرشد سياحي', 'انتقالات']],
            ['key' => 'sharm-adventure', 'name' => 'مغامرة شرم الشيخ والبحر الأحمر', 'type' => TripType::Adventure, 'destination' => 'شرم الشيخ', 'region' => 'سينا', 'duration' => '5 أيام / 4 ليالٍ', 'meeting_time' => '10:00 صباحًا في مطار شرم الدولي', 'free_cancellation_hours' => 24, 'adult_price' => 620, 'child_price' => 390, 'description' => 'برنامج شاطئي مليء بالأنشطة والرحلات البحرية في البحر الأحمر.', 'inclusions' => ['فندق 5 نجوم', 'رحلة بحرية', 'غوص وسنوركلينج', 'نقل من وإلى المطار']],
            ['key' => 'dubai-city', 'name' => 'دبي: مدينة المستقبل', 'type' => TripType::GroupProgram, 'destination' => 'دبي', 'region' => 'الخليج', 'duration' => '6 أيام / 5 ليالٍ', 'meeting_time' => '08:00 صباحًا في مطار دبي الدولي', 'free_cancellation_hours' => 72, 'adult_price' => 1100, 'child_price' => 750, 'description' => 'اكتشف برج خليفة ودبي مول والصحراء في برنامج جماعي متكامل.', 'inclusions' => ['فندق 4 نجوم', 'جولات يومية', 'إفطار', 'تأمين سفر']],
        ];
        $trips = [];
        foreach ($definitions as $definition) {
            $trip = Trip::updateOrCreate(
                ['partner_id' => $company->id, 'name' => $definition['name']],
                array_diff_key(array_merge($definition, ['partner_id' => $company->id, 'status' => TripStatus::Published, 'commission_rate' => 10, 'published_at' => now()]), ['key' => true])
            );
            TripImage::updateOrCreate(['trip_id' => $trip->id, 'sort_order' => 0], ['path' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73f6e?auto=format&fit=crop&w=1200&q=80', 'is_cover' => true]);
            TripImage::updateOrCreate(['trip_id' => $trip->id, 'sort_order' => 1], ['path' => 'https://images.unsplash.com/photo-1548013146-72479768bada?auto=format&fit=crop&w=1200&q=80', 'is_cover' => false]);
            foreach ([15, 45] as $index => $days) {
                TripDeparture::updateOrCreate(
                    ['trip_id' => $trip->id, 'date' => today()->addDays($days)->toDateString()],
                    ['time' => '08:00', 'location' => 'ميدان التحرير - القاهرة', 'seats_total' => 24, 'seats_booked' => $index ? 8 : 4, 'status' => 'available']
                );
            }
            foreach ([['day' => 1, 'title' => 'الوصول والاستقبال', 'description' => 'استقبال الضيوف وتسجيل الدخول'], ['day' => 2, 'title' => 'جولة استكشافية', 'description' => 'زيارة أهم المعالم السياحية'], ['day' => 3, 'title' => 'تجربة محلية', 'description' => 'وقت حر وتجربة الطعام المحلي']] as $sort => $item) {
                TripItinerary::updateOrCreate(['trip_id' => $trip->id, 'day' => $item['day']], $item + ['time' => '09:00', 'sort_order' => $sort]);
            }
            $trips[$definition['key']] = $trip->fresh();
        }
        return $trips;
    }

    private function seedHotel(Partner $hotel): array
    {
        $profile = HotelProfile::updateOrCreate(
            ['partner_id' => $hotel->id],
            ['name' => 'فندق النيل جراند', 'star_rating' => 5, 'city' => 'الأقصر', 'address' => 'كورنيش النيل، الأقصر', 'latitude' => 25.6872, 'longitude' => 32.6396, 'check_in_time' => '14:00', 'check_out_time' => '12:00', 'reception_phone' => '+20952345678', 'description' => 'فندق فاخر بإطلالة مباشرة على النيل، مناسب للعائلات ورحلات شهر العسل.', 'cancellation_policy' => 'إلغاء مجاني قبل 48 ساعة من الوصول.', 'amenities' => ['free_wifi', 'pool', 'spa', 'restaurant', 'breakfast', 'airport_transfer'], 'is_published' => true, 'published_at' => now()]
        );
        foreach (['https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=1200&q=80'] as $sort => $path) {
            HotelImage::updateOrCreate(['partner_id' => $hotel->id, 'sort_order' => $sort], ['path' => $path, 'is_cover' => $sort === 0]);
        }
        $roomTypes = [];
        foreach ([['name' => 'غرفة ديلوكس بإطلالة نيل', 'bed_type' => 'سرير كينج', 'area_sqm' => 38, 'max_adults' => 2, 'max_children' => 1, 'total_rooms' => 18, 'base_price' => 145, 'breakfast_included' => true], ['name' => 'جناح عائلي', 'bed_type' => 'سرير كينج + سريرين مفردين', 'area_sqm' => 65, 'max_adults' => 4, 'max_children' => 2, 'total_rooms' => 8, 'base_price' => 240, 'breakfast_included' => true]] as $roomTypeIndex => $definition) {
            $room = RoomType::updateOrCreate(['partner_id' => $hotel->id, 'name' => $definition['name']], $definition + ['partner_id' => $hotel->id, 'is_published' => true, 'image_path' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1000&q=80']);
            $roomPrefix = $roomTypeIndex === 0 ? '10' : '20';
            foreach (range(1, min(3, (int) $room->total_rooms)) as $number) {
                Room::updateOrCreate(['room_type_id' => $room->id, 'number' => $roomPrefix.$number], ['floor' => $roomTypeIndex + 1, 'status' => RoomStatus::Active]);
            }
            foreach (range(0, 30) as $day) {
                RoomRate::updateOrCreate(['room_type_id' => $room->id, 'date' => today()->addDays($day)->toDateString()], ['price' => (float) $room->base_price + ($day % 7 === 5 ? 25 : 0), 'status' => $day % 7 === 5 ? RoomRateStatus::Holiday : RoomRateStatus::Available]);
            }
            $roomTypes[] = $room;
        }
        return ['profile' => $profile, 'roomTypes' => $roomTypes];
    }

    private function seedCustomers(): array
    {
        $definitions = [
            ['key' => 'ahmed', 'name' => 'أحمد محمد', 'email' => 'ahmed.customer@example.com', 'phone' => '+201011111111', 'gender' => CustomerGender::Male, 'city' => 'القاهرة'],
            ['key' => 'sara', 'name' => 'سارة محمود', 'email' => 'sara.customer@example.com', 'phone' => '+201022222222', 'gender' => CustomerGender::Female, 'city' => 'الإسكندرية'],
            ['key' => 'omar', 'name' => 'عمر خالد', 'email' => 'omar.customer@example.com', 'phone' => '+201033333333', 'gender' => CustomerGender::Male, 'city' => 'الجيزة'],
        ];
        $customers = [];
        foreach ($definitions as $definition) {
            $customer = Customer::updateOrCreate(
                ['email' => $definition['email']],
                array_diff_key(array_merge($definition, ['password' => self::PASSWORD, 'nationality' => 'Egyptian', 'country_code' => 'EG', 'locale' => 'ar', 'status' => 'active', 'birth_date' => '1992-05-15', 'email_verified_at' => now(), 'marketing_consent' => true, 'last_login_at' => now()]), ['key' => true])
            );
            $customers[$definition['key']] = $customer;
        }
        return $customers;
    }

    private function seedTravelers(array $customers): void
    {
        foreach ($customers as $key => $customer) {
            CustomerTraveler::updateOrCreate(
                ['customer_id' => $customer->id, 'id_type' => TravelerIdType::Passport, 'id_number' => 'P-'.$customer->id.'001'],
                ['full_name' => $customer->name, 'name_ar' => $customer->name, 'name_en' => $key === 'sara' ? 'Sara Mahmoud' : ($key === 'omar' ? 'Omar Khaled' : 'Ahmed Mohamed'), 'nationality' => 'Egyptian', 'gender' => $customer->gender, 'birth_date' => '1992-05-15', 'relationship' => TravelerRelationship::Self, 'passport_number' => 'P-'.$customer->id.'001', 'passport_issuer' => 'Egypt', 'passport_issue_date' => '2022-01-10', 'passport_expiry_date' => '2032-01-10', 'phone' => $customer->phone, 'email' => $customer->email, 'is_primary' => true]
            );
            CustomerTraveler::updateOrCreate(
                ['customer_id' => $customer->id, 'id_type' => TravelerIdType::Passport, 'id_number' => 'P-'.$customer->id.'002'],
                ['full_name' => 'مرافق تجريبي', 'name_ar' => 'مرافق تجريبي', 'name_en' => 'Demo Companion', 'nationality' => 'Egyptian', 'gender' => CustomerGender::Female, 'birth_date' => '1995-08-20', 'relationship' => TravelerRelationship::Spouse, 'passport_number' => 'P-'.$customer->id.'002', 'passport_issuer' => 'Egypt', 'passport_issue_date' => '2021-03-01', 'passport_expiry_date' => '2031-03-01', 'is_primary' => false]
            );
        }
    }

    private function seedVisaCatalog(Partner $company): array
    {
        $countries = [];
        foreach ([['code' => 'AE', 'name' => 'الإمارات العربية المتحدة'], ['code' => 'TR', 'name' => 'تركيا'], ['code' => 'GE', 'name' => 'جورجيا'], ['code' => 'AZ', 'name' => 'أذربيجان']] as $data) {
            $country = VisaCountry::updateOrCreate(['code' => $data['code']], ['name' => $data['name'], 'is_active' => true, 'responsible_partner_id' => $company->id]);
            $type = VisaType::updateOrCreate(['visa_country_id' => $country->id, 'name' => 'تأشيرة سياحية'], ['price' => 120, 'stay_days' => 30, 'processing_days_min' => 5, 'processing_days_max' => 10, 'entries' => 'single', 'is_active' => true, 'sort_order' => 0]);
            foreach ([['name' => 'صورة جواز السفر', 'format' => 'PDF / JPG', 'is_required' => true], ['name' => 'صورة شخصية حديثة', 'format' => 'JPG', 'is_required' => true], ['name' => 'كشف حساب بنكي', 'format' => 'PDF', 'is_required' => true], ['name' => 'حجز فندق', 'format' => 'PDF', 'is_required' => false]] as $sort => $document) {
                VisaTypeDocument::updateOrCreate(['visa_type_id' => $type->id, 'name' => $document['name']], $document + ['sort_order' => $sort]);
            }
            $countries[$data['code']] = ['country' => $country, 'type' => $type];
        }
        return $countries;
    }

    private function seedEsimCatalog(): array
    {
        EsimSetting::updateOrCreate(['provider_name' => 'Demo eSIM Provider'], ['provider_name' => 'Demo eSIM Provider', 'status' => 'connected', 'last_synced_at' => now(), 'countries_available' => 45, 'account_balance' => 1250, 'margin_percent' => 35]);
        $packages = [];
        foreach ([['country' => 'تركيا', 'data_amount' => '5GB', 'validity_days' => 15, 'provider_cost' => 8, 'sell_price' => 14], ['country' => 'الإمارات', 'data_amount' => '10GB', 'validity_days' => 30, 'provider_cost' => 15, 'sell_price' => 25], ['country' => 'أوروبا', 'data_amount' => '20GB', 'validity_days' => 30, 'provider_cost' => 25, 'sell_price' => 39]] as $data) {
            $package = EsimPackage::updateOrCreate(['country' => $data['country'], 'data_amount' => $data['data_amount']], $data + ['final_cost' => $data['provider_cost'], 'unlimited' => false, 'is_published' => true, 'coverage' => 'شبكات متعددة', 'speed' => '4G / 5G', 'refund_policy' => 'استرداد قبل التفعيل فقط', 'features' => 'تفعيل فوري، دعم فني على مدار الساعة', 'activation' => 'QR Code']);
            $packages[$data['country']] = $package;
        }
        return $packages;
    }

    private function seedBookings(Partner $company, array $trips, array $customers): void
    {
        $trip = $trips['nile-cruise'];
        $departure = $trip->departures()->first();
        foreach ([['customer' => $customers['ahmed'], 'status' => BookingStatus::Confirmed, 'adults' => 2, 'children' => 1], ['customer' => $customers['sara'], 'status' => BookingStatus::Pending, 'adults' => 1, 'children' => 0]] as $index => $data) {
            $total = $data['adults'] * (float) $trip->adult_price + $data['children'] * (float) $trip->child_price;
            $commission = round($total * ((float) $company->commission_rate / 100), 2);
            Booking::updateOrCreate(['reference' => 'TR-DEMO-'.($index + 1)], ['partner_id' => $company->id, 'trip_id' => $trip->id, 'departure_id' => $departure?->id, 'customer_id' => $data['customer']->id, 'client_name' => $data['customer']->name, 'client_phone' => $data['customer']->phone, 'client_email' => $data['customer']->email, 'adults' => $data['adults'], 'children' => $data['children'], 'total_amount' => $total, 'commission_amount' => $commission, 'status' => $data['status'], 'notes' => 'حجز تجريبي للواجهة']);
        }
    }

    private function seedHotelBookings(array $hotel, array $customers): void
    {
        $room = $hotel['roomTypes'][0];
        HotelBooking::updateOrCreate(['reference' => 'TW-DEMO-001'], ['partner_id' => $room->partner_id, 'room_type_id' => $room->id, 'room_id' => $room->rooms()->first()?->id, 'customer_id' => $customers['ahmed']->id, 'guest_name' => $customers['ahmed']->name, 'guest_phone' => $customers['ahmed']->phone, 'guest_email' => $customers['ahmed']->email, 'adults' => 2, 'children' => 1, 'check_in' => today()->addDays(10), 'check_out' => today()->addDays(14), 'nights' => 4, 'total_amount' => 580, 'commission_amount' => 87, 'source' => BookingSource::Traway, 'status' => HotelBookingStatus::Confirmed, 'arrival_time' => '15:00', 'notes' => 'غرفة بإطلالة على النيل']);
        HotelBooking::updateOrCreate(['reference' => 'TW-DEMO-002'], ['partner_id' => $room->partner_id, 'room_type_id' => $room->id, 'customer_id' => $customers['sara']->id, 'guest_name' => $customers['sara']->name, 'guest_phone' => $customers['sara']->phone, 'guest_email' => $customers['sara']->email, 'adults' => 1, 'children' => 0, 'check_in' => today()->addDays(20), 'check_out' => today()->addDays(22), 'nights' => 2, 'total_amount' => 290, 'commission_amount' => 43.5, 'source' => BookingSource::Traway, 'status' => HotelBookingStatus::Pending]);
    }

    private function seedFlightBookings(Partner $company, array $customers): void
    {
        FlightBooking::updateOrCreate(
            ['pnr' => 'TRWDEMO1'],
            ['partner_id' => $company->id, 'customer_id' => $customers['ahmed']->id, 'client_name' => $customers['ahmed']->name, 'client_phone' => $customers['ahmed']->phone, 'client_email' => $customers['ahmed']->email, 'origin' => 'القاهرة', 'destination' => 'دبي', 'airline' => 'مصر للطيران', 'flight_date' => today()->addDays(25), 'passengers' => 2, 'amount' => 740, 'commission_amount' => 74, 'status' => FlightBookingStatus::Confirmed]
        );
        FlightBooking::updateOrCreate(
            ['pnr' => 'TRWDEMO2'],
            ['partner_id' => $company->id, 'customer_id' => $customers['sara']->id, 'client_name' => $customers['sara']->name, 'client_phone' => $customers['sara']->phone, 'client_email' => $customers['sara']->email, 'origin' => 'القاهرة', 'destination' => 'إسطنبول', 'airline' => 'الخطوط التركية', 'flight_date' => today()->addDays(40), 'passengers' => 1, 'amount' => 430, 'commission_amount' => 43, 'status' => FlightBookingStatus::Pending]
        );
    }

    private function seedVisaRequests(Partner $company, array $visa, array $customers): void
    {
        $type = $visa['AE']['type'];
        $request = VisaRequest::updateOrCreate(['reference' => 'TW-VISA-001'], ['partner_id' => $company->id, 'customer_id' => $customers['ahmed']->id, 'client_name' => $customers['ahmed']->name, 'client_email' => $customers['ahmed']->email, 'client_phone' => $customers['ahmed']->phone, 'country_code' => 'AE', 'visa_type_id' => $type->id, 'visa_type' => VisaTypeEnum::Tourist, 'validity_days' => 30, 'amount' => 120, 'commission_amount' => 18, 'status' => VisaRequestStatus::Submitted, 'submitted_at' => now()->subDays(2)]);
        foreach ([['type' => 'passport', 'status' => VisaDocumentStatus::Approved], ['type' => 'personal_photo', 'status' => VisaDocumentStatus::Approved], ['type' => 'bank_statement', 'status' => VisaDocumentStatus::PendingReview], ['type' => 'flight', 'status' => VisaDocumentStatus::NotUploaded], ['type' => 'hotel', 'status' => VisaDocumentStatus::NotUploaded, 'is_optional' => true]] as $document) {
            VisaDocument::updateOrCreate(['visa_request_id' => $request->id, 'type' => $document['type']], ['file_path' => $document['status'] === VisaDocumentStatus::NotUploaded ? null : 'demo/visa/'.$document['type'].'.pdf', 'original_name' => $document['type'].'.pdf', 'size_bytes' => 240000, 'is_optional' => $document['is_optional'] ?? false, 'status' => $document['status']]);
        }
        VisaRequest::updateOrCreate(['reference' => 'TW-VISA-002'], ['partner_id' => $company->id, 'customer_id' => $customers['sara']->id, 'client_name' => $customers['sara']->name, 'client_email' => $customers['sara']->email, 'client_phone' => $customers['sara']->phone, 'country_code' => 'TR', 'visa_type_id' => $visa['TR']['type']->id, 'visa_type' => VisaTypeEnum::Tourist, 'validity_days' => 30, 'amount' => 120, 'commission_amount' => 18, 'status' => VisaRequestStatus::Incomplete]);
    }

    private function seedEsimOrders(array $packages, array $customers): void
    {
        $package = $packages['تركيا'];
        EsimOrder::updateOrCreate(['reference' => 'TW-ESIM-001'], ['esim_package_id' => $package->id, 'customer_id' => $customers['ahmed']->id, 'client_name' => $customers['ahmed']->name, 'client_email' => $customers['ahmed']->email, 'amount' => $package->sell_price, 'commission_amount' => 6, 'status' => EsimOrderStatus::Active]);
        EsimOrder::updateOrCreate(['reference' => 'TW-ESIM-002'], ['esim_package_id' => $packages['الإمارات']->id, 'customer_id' => $customers['sara']->id, 'client_name' => $customers['sara']->name, 'client_email' => $customers['sara']->email, 'amount' => $packages['الإمارات']->sell_price, 'commission_amount' => 10, 'status' => EsimOrderStatus::Pending]);
    }

    private function recalculateCustomers(array $customers): void
    {
        foreach ($customers as $customer) {
            $customer->recalculate();
        }
    }

    private function seedCustomerExperience(array $customers, array $trips, array $hotel, User $admin): void
    {
        $customer = $customers['ahmed'];
        Favorite::updateOrCreate(['customer_id' => $customer->id, 'favoritable_type' => Trip::class, 'favoritable_id' => $trips['nile-cruise']->id], ['favorite_type' => FavoriteType::Trip, 'note' => 'رحلة مفضلة']);
        Favorite::updateOrCreate(['customer_id' => $customer->id, 'favoritable_type' => HotelProfile::class, 'favoritable_id' => $hotel['profile']->id], ['favorite_type' => FavoriteType::Hotel, 'note' => 'فندق مناسب للعائلة']);
        foreach ([['type' => 'promotion', 'category' => 'success', 'priority' => 'high', 'title' => 'خصم خاص لك', 'body' => 'احصل على خصم 15% على رحلتك القادمة.', 'read_at' => null], ['type' => 'booking', 'category' => 'info', 'priority' => 'normal', 'title' => 'تم تأكيد حجزك', 'body' => 'تم تأكيد حجز رحلة الأقصر وأسوان.', 'read_at' => now()->subDay()], ['type' => 'system', 'category' => 'info', 'priority' => 'low', 'title' => 'أهلًا بك في Traway', 'body' => 'استكشف خدمات السفر والحجوزات من مكان واحد.', 'read_at' => null]] as $notification) {
            CustomerNotification::updateOrCreate(['customer_id' => $customer->id, 'title' => $notification['title']], $notification + ['action_label' => 'عرض التفاصيل', 'action_url' => '/home']);
        }
        $ticket = SupportTicket::updateOrCreate(['reference' => 'TK-DEMO-000001'], ['customer_id' => $customer->id, 'subject' => 'استفسار عن حجز الفندق', 'description' => 'أريد معرفة تفاصيل وقت تسجيل الدخول والغرفة.', 'category' => SupportTicketCategory::Hotel, 'status' => SupportTicketStatus::AwaitingCustomer, 'priority' => SupportTicketPriority::Normal, 'related_type' => HotelBooking::class, 'related_id' => $customer->hotelBookings()->first()?->id, 'assigned_to' => $admin->id, 'first_response_at' => now()->subHours(4), 'replies_count' => 1, 'last_reply_at' => now()->subHours(4)]);
        SupportTicketReply::updateOrCreate(['support_ticket_id' => $ticket->id, 'body' => 'مرحبًا، موعد تسجيل الدخول الساعة 2 ظهرًا.'], ['sender_type' => SupportReplySenderType::Agent, 'customer_id' => $customer->id, 'user_id' => $admin->id, 'is_internal_note' => false, 'status_after' => SupportTicketStatus::AwaitingCustomer]);

        // ===== المستندات المحفوظة للعميل (صورة جواز + صورة شخصية) =====
        $this->seedCustomerDocuments($customer);
    }

    private function seedCustomerDocuments(Customer $customer): void
    {
        // ملفات تجريبية بسيطة (1x1 PNG) كنقطة بداية — مكانها disk `local`
        $passportPath = "customer-documents/{$customer->id}/passport_photo-demo.png";
        $personalPath = "customer-documents/{$customer->id}/personal_photo-demo.png";

        // صورة تجريبية 1x1 PNG شفافة
        $placeholder = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8z8BQDwAEhQGAhQmB9gAAAABJRU5ErkJggg==');

        if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($passportPath)) {
            \Illuminate\Support\Facades\Storage::disk('local')->put($passportPath, $placeholder);
        }
        if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($personalPath)) {
            \Illuminate\Support\Facades\Storage::disk('local')->put($personalPath, $placeholder);
        }

        CustomerDocument::updateOrCreate(
            ['customer_id' => $customer->id, 'type' => 'passport_photo'],
            ['title' => 'صورة جواز السفر', 'file_path' => $passportPath, 'mime' => 'image/png', 'size_bytes' => strlen($placeholder), 'expires_at' => now()->addYears(2)]
        );

        CustomerDocument::updateOrCreate(
            ['customer_id' => $customer->id, 'type' => 'personal_photo'],
            ['title' => 'صورة شخصية', 'file_path' => $personalPath, 'mime' => 'image/png', 'size_bytes' => strlen($placeholder)]
        );
    }

    private function seedOffersAndSettings(): void
    {
        $tripPromo = Promotion::updateOrCreate(['title' => 'اكتشف مصر بخصم خاص'], ['service' => 'trip', 'destination' => 'الأقصر وأسوان', 'discount_percent' => 15, 'image_path' => 'https://images.unsplash.com/photo-1568322445389-f64ac2515020?auto=format&fit=crop&w=1200&q=80', 'is_featured' => true, 'is_active' => true, 'starts_at' => today()->subDays(5), 'ends_at' => today()->addDays(45)]);
        $hotelPromo = Promotion::updateOrCreate(['title' => 'إقامة فاخرة في الأقصر'], ['service' => 'hotel', 'destination' => 'الأقصر', 'discount_percent' => 20, 'image_path' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80', 'is_featured' => true, 'is_active' => true, 'starts_at' => today(), 'ends_at' => today()->addDays(30)]);

        // ربط العروض بالكيانات (promotables)
        $nileTrip = Trip::where('destination', 'الأقصر وأسوان')->first();
        if ($nileTrip && $tripPromo) {
            \Illuminate\Support\Facades\DB::table('promotables')->updateOrInsert(
                ['promotion_id' => $tripPromo->id, 'promotable_type' => 'trip', 'promotable_id' => $nileTrip->id],
                ['promotion_id' => $tripPromo->id, 'promotable_type' => 'trip', 'promotable_id' => $nileTrip->id]
            );
        }

        $luxorHotel = HotelProfile::where('city', 'الأقصر')->first();
        if ($luxorHotel && $hotelPromo) {
            \Illuminate\Support\Facades\DB::table('promotables')->updateOrInsert(
                ['promotion_id' => $hotelPromo->id, 'promotable_type' => 'hotel', 'promotable_id' => $luxorHotel->id],
                ['promotion_id' => $hotelPromo->id, 'promotable_type' => 'hotel', 'promotable_id' => $luxorHotel->id]
            );
        }

        PromoCode::updateOrCreate(['code' => 'TRAWAY15'], ['discount_percent' => 15, 'scope' => 'all', 'max_uses' => 1000, 'used_count' => 12, 'starts_at' => today()->subDays(10), 'ends_at' => today()->addMonths(2), 'is_active' => true]);
        FeaturedPackage::updateOrCreate(['name' => 'باقة دبي العائلية'], ['destination' => 'دبي', 'nights' => 5, 'price' => 1299, 'currency' => 'USD', 'image_path' => 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?auto=format&fit=crop&w=1200&q=80', 'includes' => ['فندق 4 نجوم', 'تذاكر برج خليفة', 'نقل من وإلى المطار'], 'sort_order' => 1, 'is_active' => true]);
        foreach ([['group' => 'general', 'key' => 'platform.name', 'value' => ['ar' => 'تراوي', 'en' => 'Traway'], 'type' => 'array'], ['group' => 'support', 'key' => 'support.phone', 'value' => '+201000000000', 'type' => 'string'], ['group' => 'support', 'key' => 'support.email', 'value' => 'support@traway.com', 'type' => 'string'], ['group' => 'flights', 'key' => 'flights.enabled', 'value' => true, 'type' => 'boolean'], ['group' => 'payments', 'key' => 'payments.currency', 'value' => 'USD', 'type' => 'string']] as $setting) {
            PlatformSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }

    private function seedPartnerBackOffice(array $users, array $hotel): void
    {
        $bookingRole = EmployeeRole::where('partner_id', $users['company']->id)->where('name->en', 'Booking Specialist')->first();
        User::updateOrCreate(
            ['email' => 'employee@niletours.com'],
            ['name' => 'يوسف علي', 'phone' => '+201055555555', 'password' => self::PASSWORD, 'role' => UserRole::Employee, 'employee_type' => 'partner_staff', 'employee_role_id' => $bookingRole?->id, 'partner_id' => $users['company']->id, 'permissions' => null, 'status' => UserStatus::Active, 'preferred_locale' => 'ar', 'email_verified_at' => now()]
        );
        $companyProfile = CompanyProfile::updateOrCreate(['partner_id' => $users['company']->id], ['license_number' => 'TL-1840-A', 'phone' => '+201000000002', 'email' => 'hello@niletours.com', 'address' => 'شارع جامعة الدول، المهندسين، القاهرة', 'about' => 'شركة سياحة مصرية متخصصة في البرامج الثقافية والرحلات العائلية.', 'bank_name' => 'بنك مصر', 'account_name' => 'Nile Tours LLC', 'iban' => 'EG123456789012345678901234', 'currency' => 'USD']);
        CompanyDocument::updateOrCreate(['company_profile_id' => $companyProfile->id, 'type' => 'tourism_license'], ['file_path' => 'demo/company/tourism-license.pdf', 'original_name' => 'tourism-license.pdf']);
        PartnerDocument::updateOrCreate(['partner_id' => $users['company']->id, 'type' => 'commercial_register'], ['file_path' => 'demo/company/commercial-register.pdf', 'expiry_date' => today()->addYear()]);
        PartnerDocument::updateOrCreate(['partner_id' => $users['hotel']->id, 'type' => 'hotel_license'], ['file_path' => 'demo/hotel/hotel-license.pdf', 'expiry_date' => today()->addMonths(8)]);
        PartnerPayout::updateOrCreate(['reference' => 'PO-DEMO-2026-0001'], ['partner_id' => $users['company']->id, 'period_from' => today()->subMonth()->startOfMonth(), 'period_to' => today()->subMonth()->endOfMonth(), 'gross_sales' => 12800, 'commission_rate' => 10, 'platform_commission' => 1280, 'net_payable' => 11520, 'status' => 'pending', 'notes' => 'كشف تجريبي للشركة']);
        PartnerRequest::updateOrCreate(['request_number' => 'P-DEMO-1001'], ['type' => PartnerType::Hotel, 'business_name' => 'فندق الواحة', 'city' => 'الغردقة', 'contact_name' => 'محمود حسن', 'phone' => '+201044444444', 'email' => 'oasis@example.com', 'status' => RequestStatus::Pending, 'accepted_terms_at' => now()->subDays(2)]);
        Activity::updateOrCreate(['partner_id' => $users['company']->id, 'description' => 'تم إنشاء رحلة الأقصر وأسوان التجريبية'], ['user_id' => $users['companyOwner']->id, 'module' => 'trips', 'action' => 'created', 'subject_type' => Trip::class, 'subject_id' => Trip::where('name', 'رحلة نيلية من الأقصر إلى أسوان')->value('id')]);
        ReferenceCounter::updateOrCreate(['key' => 'TR'], ['value' => 1005]);
        ReferenceCounter::updateOrCreate(['key' => 'TW'], ['value' => 1005]);
    }
}
