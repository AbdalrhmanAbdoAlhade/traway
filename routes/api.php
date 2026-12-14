<?php

use App\Http\Controllers\Api\V1\ActivationController;
use App\Http\Controllers\Api\V1\Admin\AdminBookingController;
use App\Http\Controllers\Api\V1\Admin\AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminFinanceController;
use App\Http\Controllers\Api\V1\Admin\AdminOfferController;
use App\Http\Controllers\Api\V1\Admin\AdminPartnerController;
use App\Http\Controllers\Api\V1\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Api\V1\Admin\EmployeeRoleController as AdminEmployeeRoleController;
use App\Http\Controllers\Api\V1\Admin\EsimController;
use App\Http\Controllers\Api\V1\Admin\PartnerRequestController as AdminPartnerRequestController;
use App\Http\Controllers\Api\V1\Admin\PlatformSettingController;
use App\Http\Controllers\Api\V1\Admin\TripReviewController;
use App\Http\Controllers\Api\V1\Admin\VisaCatalogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Company\BookingController;
use App\Http\Controllers\Api\V1\Company\CompanyFinanceController;
use App\Http\Controllers\Api\V1\Company\CompanyProfileController;
use App\Http\Controllers\Api\V1\Company\CompanyVisaCatalogController;
use App\Http\Controllers\Api\V1\Company\DashboardController;
use App\Http\Controllers\Api\V1\Company\TripController;
use App\Http\Controllers\Api\V1\Company\VisaDocumentController;
use App\Http\Controllers\Api\V1\Company\VisaRequestController;
use App\Http\Controllers\Api\V1\Customer\CustomerAuthController;
use App\Http\Controllers\Api\V1\Customer\CustomerEsimController;
use App\Http\Controllers\Api\V1\Customer\CustomerFavoriteController;
use App\Http\Controllers\Api\V1\Customer\CustomerFlightController;
use App\Http\Controllers\Api\V1\Customer\CustomerHomeController;
use App\Http\Controllers\Api\V1\Customer\CustomerHotelController;
use App\Http\Controllers\Api\V1\Customer\CustomerNotificationController;
use App\Http\Controllers\Api\V1\Customer\CustomerProfileController;
use App\Http\Controllers\Api\V1\Customer\CustomerDocumentController;
use App\Http\Controllers\Api\V1\Customer\CustomerSupportController;
use App\Http\Controllers\Api\V1\Customer\CustomerTourController;
use App\Http\Controllers\Api\V1\Customer\CustomerTravelerController;
use App\Http\Controllers\Api\V1\Customer\CustomerVisaController;
use App\Http\Controllers\Api\V1\EmployeeController as PartnerEmployeeController;
use App\Http\Controllers\Api\V1\EmployeeRoleController as PartnerEmployeeRoleController;
use App\Http\Controllers\Api\V1\Hotel\HotelBookingController;
use App\Http\Controllers\Api\V1\Hotel\HotelDashboardController;
use App\Http\Controllers\Api\V1\Hotel\HotelFinanceController;
use App\Http\Controllers\Api\V1\Hotel\HotelProfileController;
use App\Http\Controllers\Api\V1\Hotel\RoomRateController;
use App\Http\Controllers\Api\V1\Hotel\RoomTypeController;
use App\Http\Controllers\Api\V1\PartnerRequestController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\Company\CompanyVisaOfferingController;
use App\Http\Controllers\Api\V1\Customer\CustomerNextTripController;
use Illuminate\Support\Facades\Route;


Route::prefix('v1')->group(function () {

    // ===== Auth =====
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:5,1');
        Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:5,1');

        Route::get('activate/{token}', [ActivationController::class, 'show']);
        Route::post('activate', [ActivationController::class, 'activate'])->middleware('throttle:10,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
        });
    });

    // ===== طلب انضمام شريك (عام) =====
    Route::post('partner-requests', [PartnerRequestController::class, 'store'])->middleware('throttle:5,1');

    // ===== Customer App (تطبيق العميل) =====
    Route::prefix('customer')->name('customer.')->group(function () {

     
    Route::get('home', [CustomerHomeController::class, 'index'])->name('home');
Route::get('home/next-trip', CustomerNextTripController::class)
    ->middleware(['auth:customer', 'customer.active'])
    ->name('home.next-trip');
    // Public customer auth routes
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register'])->middleware('throttle:5,1');
        Route::post('login', [CustomerAuthController::class, 'login'])->middleware('throttle:5,1');

        // ====== أضف دول ======
        Route::post('otp/send',  [CustomerAuthController::class, 'sendOtpForLogin'])->middleware('throttle:5,1');
        Route::post('otp/login', [CustomerAuthController::class, 'loginWithOtp'])->middleware('throttle:5,1');
        // ======================

        Route::post('forgot-password', [CustomerAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('reset-password',  [CustomerAuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    });

        // --- مصادقة العميل (محمية) ---
        Route::middleware(['auth:customer', 'customer.active'])->prefix('auth')->name('auth.')->group(function () {
            Route::post('logout',          [CustomerAuthController::class, 'logout'])->name('logout');
            Route::get('me',               [CustomerAuthController::class, 'me'])->name('me');
            Route::post('otp/request',     [CustomerAuthController::class, 'requestOtp']);
            Route::post('otp/verify',      [CustomerAuthController::class, 'verifyOtp']);
            Route::post('fcm-token',       [CustomerAuthController::class, 'updateFcmToken']);
            Route::post('deletion/request',[CustomerAuthController::class, 'requestDeletion']);
        });

        // --- لوحة التحكم + الملف الشخصي ---
        Route::middleware(['auth:customer', 'customer.active'])->group(function () {
            Route::get('dashboard',         [CustomerProfileController::class, 'dashboard']);

            Route::put('profile',           [CustomerProfileController::class, 'update']);
            Route::post('profile/avatar',   [CustomerProfileController::class, 'updateAvatar']);
            Route::post('profile/password', [CustomerProfileController::class, 'changePassword']);
            Route::put('preferences',       [CustomerProfileController::class, 'updatePreferences']);
        });

        // --- المستندات المحفوظة (صورة جواز + صورة شخصية + ...) ---
        Route::middleware(['auth:customer', 'customer.active'])
            ->prefix('documents')->name('documents.')
            ->group(function () {
                Route::get('/',            [CustomerDocumentController::class, 'index'])->name('index');
                Route::post('/',           [CustomerDocumentController::class, 'store'])->name('store');
                Route::get('/{id}',        [CustomerDocumentController::class, 'show'])->name('show');
                Route::get('/{id}/download', [CustomerDocumentController::class, 'download'])->name('download');
                Route::delete('/{id}',     [CustomerDocumentController::class, 'destroy'])->name('destroy');
            });

        // --- المسافرون ---
        Route::middleware(['auth:customer', 'customer.active'])
            ->prefix('travelers')->name('travelers.')
            ->group(function () {
                Route::get('/',                [CustomerTravelerController::class, 'index'])->name('index');
                Route::post('/',               [CustomerTravelerController::class, 'store'])->name('store');
                Route::get('/expiring-passports', [CustomerTravelerController::class, 'expiringPassports']);
                Route::get('/{id}',            [CustomerTravelerController::class, 'show'])->name('show');
                Route::put('/{id}',            [CustomerTravelerController::class, 'update'])->name('update');
                Route::delete('/{id}',         [CustomerTravelerController::class, 'destroy'])->name('destroy');
                Route::post('/{id}/photo',     [CustomerTravelerController::class, 'uploadPhoto']);
            });

        // --- المفضلة ---
        Route::middleware(['auth:customer', 'customer.active'])
            ->prefix('favorites')->name('favorites.')
            ->group(function () {
                Route::get('/',            [CustomerFavoriteController::class, 'index'])->name('index');
                Route::post('/',           [CustomerFavoriteController::class, 'store'])->name('store');
                Route::post('/toggle',     [CustomerFavoriteController::class, 'toggle']);
                Route::delete('/by-target',[CustomerFavoriteController::class, 'destroyByTarget']);
                Route::delete('/clear',    [CustomerFavoriteController::class, 'clear']);
                Route::get('/check',       [CustomerFavoriteController::class, 'check']);
                Route::get('/ids',         [CustomerFavoriteController::class, 'ids']);
                Route::delete('/{id}',     [CustomerFavoriteController::class, 'destroy'])->name('destroy');
            });

        // --- الإشعارات ---
        Route::middleware(['auth:customer', 'customer.active'])
            ->prefix('notifications')->name('notifications.')
            ->group(function () {
                Route::get('/',            [CustomerNotificationController::class, 'index'])->name('index');
                Route::get('/stats',       [CustomerNotificationController::class, 'stats']);
                Route::post('/read-all',   [CustomerNotificationController::class, 'markAllAsRead']);
                Route::delete('/clear',    [CustomerNotificationController::class, 'clear']);
                Route::get('/{id}',        [CustomerNotificationController::class, 'show'])->name('show');
                Route::post('/{id}/read',  [CustomerNotificationController::class, 'markAsRead']);
                Route::post('/{id}/unread',[CustomerNotificationController::class, 'markAsUnread']);
                Route::delete('/{id}',     [CustomerNotificationController::class, 'destroy'])->name('destroy');
            });

        // --- الدعم الفني ---
        Route::middleware(['auth:customer', 'customer.active'])
            ->prefix('support')->name('support.')
            ->group(function () {
                Route::get('/',              [CustomerSupportController::class, 'index'])->name('index');
                Route::post('/',             [CustomerSupportController::class, 'store'])->name('store');
                Route::get('/{id}',          [CustomerSupportController::class, 'show'])->name('show');
                Route::post('/{id}/reply',   [CustomerSupportController::class, 'reply']);
                Route::post('/{id}/reopen',  [CustomerSupportController::class, 'reopen']);
                Route::post('/{id}/rate',    [CustomerSupportController::class, 'rate']);
                Route::post('/{id}/attachment', [CustomerSupportController::class, 'uploadAttachment']);
            });

        // ===== Tours (الرحلات السياحية) =====
        // تصفّح عام + حجز محمي
        Route::get('tours',                [CustomerTourController::class, 'index'])->name('tours.index');
        Route::get('tours/destinations',   [CustomerTourController::class, 'destinations']);
       Route::get('tours/{id}', [CustomerTourController::class, 'show'])
    ->whereNumber('id')
    ->name('tours.show');

        Route::middleware(['auth:customer', 'customer.active'])->prefix('tours')->name('tours.')->group(function () {
            Route::post('bookings',                [CustomerTourController::class, 'storeBooking'])->name('bookings.store');
            Route::get('bookings',                 [CustomerTourController::class, 'myBookings'])->name('bookings.index');
            Route::get('bookings/{id}',            [CustomerTourController::class, 'showBooking'])->name('bookings.show');
            Route::post('bookings/{id}/cancel',    [CustomerTourController::class, 'cancelBooking'])->name('bookings.cancel');
        });

       
        // ===== Hotels (الفنادق) =====

        // المسارات المحمية والثابتة أولاً
        Route::middleware(['auth:customer', 'customer.active'])
            ->prefix('hotels')
            ->name('hotels.')
            ->group(function () {
                Route::post('bookings', [CustomerHotelController::class, 'storeBooking'])
                    ->name('bookings.store');

                Route::get('bookings', [CustomerHotelController::class, 'myBookings'])
                    ->name('bookings.index');

                Route::get('bookings/{id}', [CustomerHotelController::class, 'showBooking'])
                    ->whereNumber('id')
                    ->name('bookings.show');

                Route::post('bookings/{id}/cancel', [CustomerHotelController::class, 'cancelBooking'])
                    ->whereNumber('id')
                    ->name('bookings.cancel');
            });

        // المسارات العامة بعد المسارات الثابتة
        Route::get('hotels', [CustomerHotelController::class, 'index'])
            ->name('hotels.index');

        Route::get('hotels/{id}', [CustomerHotelController::class, 'show'])
            ->whereNumber('id')
            ->name('hotels.show');

        Route::get('hotels/{id}/availability', [CustomerHotelController::class, 'availability'])
            ->whereNumber('id');


        // ===== Flights (حجوزات الطيران) =====
        // العميل يستعرض حجوزاته فقط (الطيران يُحجز عبر الشركة)
        Route::middleware(['auth:customer', 'customer.active'])->prefix('flights')->name('flights.')->group(function () {
            Route::get('bookings',              [CustomerFlightController::class, 'myBookings'])->name('bookings.index');
            Route::get('bookings/{id}',         [CustomerFlightController::class, 'showBooking'])->name('bookings.show');
            Route::post('bookings/{id}/cancel', [CustomerFlightController::class, 'cancelBooking'])->name('bookings.cancel');
        });

        // ===== Visa (التأشيرات) =====
        // تصفّح الكتالوج عام + تقديم الطلبات محمي
        Route::prefix('visa')->name('visa.')->group(function () {
            Route::get('countries',             [CustomerVisaController::class, 'countries'])->name('countries');
            Route::get('countries/{countryId}/types', [CustomerVisaController::class, 'typesByCountry'])->name('types');
            Route::get('types/{id}',            [CustomerVisaController::class, 'showType'])->name('types.show');
        });

        Route::middleware(['auth:customer', 'customer.active'])->prefix('visa')->name('visa.')->group(function () {
            Route::post('requests',                 [CustomerVisaController::class, 'storeRequest'])->name('requests.store');
            Route::get('requests',                  [CustomerVisaController::class, 'myRequests'])->name('requests.index');
            Route::get('requests/{id}',             [CustomerVisaController::class, 'showRequest'])->name('requests.show');
            Route::post('requests/{id}/documents',  [CustomerVisaController::class, 'uploadDocument'])->name('requests.upload');
            Route::post('requests/{id}/submit',     [CustomerVisaController::class, 'submitRequest'])->name('requests.submit');
          Route::post('requests/{id}/cancel', [CustomerVisaController::class, 'cancelRequest'])->name('requests.cancel');
          Route::delete('requests/{id}/documents/{documentId}', [CustomerVisaController::class, 'deleteDocument'])->name('requests.documents.destroy');
        });

        // ===== eSIM (الشرائح) =====
        // تصفّح الباقات عام + الشراء محمي
        Route::prefix('esim')->name('esim.')->group(function () {
            Route::get('/',         [CustomerEsimController::class, 'index'])->name('index');
            Route::get('countries', [CustomerEsimController::class, 'countries']);
           Route::get('/{id}', [CustomerEsimController::class, 'show'])
    ->whereNumber('id');
        });

        Route::middleware(['auth:customer', 'customer.active'])->prefix('esim')->name('esim.')->group(function () {
            Route::post('orders',              [CustomerEsimController::class, 'storeOrder'])->name('orders.store');
          Route::post('validate-coupon', [CustomerEsimController::class, 'validateCoupon'])->name('validate-coupon');
            Route::get('orders',               [CustomerEsimController::class, 'myOrders'])->name('orders.index');
            Route::get('orders/{id}',          [CustomerEsimController::class, 'showOrder'])->name('orders.show');
            Route::post('orders/{id}/cancel',  [CustomerEsimController::class, 'cancelOrder'])->name('orders.cancel');
        });
    });

    // ===== Hotel =====
    Route::middleware(['auth:sanctum', 'role:hotel_owner,employee'])
        ->prefix('hotel')
        ->group(function () {

            Route::get('dashboard', [HotelDashboardController::class, 'index'])->middleware('permission:dashboard,view');

            Route::middleware('permission:rooms,view')->group(function () {
                Route::get('room-types', [RoomTypeController::class, 'index']);
                Route::get('room-types/{roomType}', [RoomTypeController::class, 'show']);
                Route::get('room-types/{roomType}/rates', [RoomRateController::class, 'calendar']);
            });
            Route::post('room-types', [RoomTypeController::class, 'store'])->middleware('permission:rooms,add');
            Route::put('room-types/{roomType}', [RoomTypeController::class, 'update'])->middleware('permission:rooms,edit');
            Route::delete('room-types/{roomType}', [RoomTypeController::class, 'destroy'])->middleware('permission:rooms,delete');
            Route::post('room-types/{roomType}/publish', [RoomTypeController::class, 'publish'])->middleware('permission:rooms,edit');
            Route::post('room-types/{roomType}/rates/bulk', [RoomRateController::class, 'bulk'])->middleware('permission:rooms,edit');

            Route::middleware('permission:hotel_bookings,view')->group(function () {
              Route::post('bookings/verify-qr', [HotelBookingController::class, 'verifyQr']);
                Route::get('bookings', [HotelBookingController::class, 'index']);
                Route::get('bookings/{hotelBooking}', [HotelBookingController::class, 'show']);
            });
            Route::post('bookings', [HotelBookingController::class, 'store'])->middleware('permission:hotel_bookings,add');
            Route::post('bookings/{hotelBooking}/confirm', [HotelBookingController::class, 'confirm'])->middleware('permission:hotel_bookings,edit');
            Route::post('bookings/{hotelBooking}/check-in', [HotelBookingController::class, 'checkIn'])->middleware('permission:hotel_bookings,edit');
            Route::post('bookings/{hotelBooking}/check-out', [HotelBookingController::class, 'checkOut'])->middleware('permission:hotel_bookings,edit');
            Route::post('bookings/{hotelBooking}/cancel', [HotelBookingController::class, 'cancel'])->middleware('permission:hotel_bookings,edit');

            Route::get('profile', [HotelProfileController::class, 'show'])->middleware('permission:hotel_profile,view');
            Route::post('profile', [HotelProfileController::class, 'update'])->middleware('permission:hotel_profile,edit');
            Route::post('profile/publish', [HotelProfileController::class, 'publish'])->middleware('permission:hotel_profile,edit');

            // ===== المالية (التقارير المالية للفندق) =====
            Route::middleware('permission:finance,view')->group(function () {
                Route::get('finance', [HotelFinanceController::class, 'index']);
                Route::get('finance/payouts', [HotelFinanceController::class, 'payouts']);
                Route::get('finance/payouts/{payout}', [HotelFinanceController::class, 'show'])
                    ->whereNumber('payout');
            });
        });

    // ===== Company =====
    Route::middleware(['auth:sanctum', 'role:company_owner,hotel_owner,employee'])
        ->prefix('company')
        ->group(function () {

            Route::get('dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard,view');

            // الرحلات والبرامج
            Route::middleware('permission:trips,view')->group(function () {
                Route::get('trips', [TripController::class, 'index']);
                Route::get('trips/{trip}', [TripController::class, 'show']);
            });
            Route::post('trips', [TripController::class, 'store'])->middleware('permission:trips,add');
            Route::put('trips/{trip}', [TripController::class, 'update'])->middleware('permission:trips,edit');
            Route::delete('trips/{trip}', [TripController::class, 'destroy'])->middleware('permission:trips,delete');
            Route::post('trips/{trip}/status', [TripController::class, 'changeStatus'])->middleware('permission:trips,edit');

            // الحجوزات
            Route::middleware('permission:bookings,view')->group(function () {
                  Route::post('bookings/verify-qr', [BookingController::class, 'verifyQr']);
                Route::get('bookings', [BookingController::class, 'index']);
                Route::get('bookings/{booking}', [BookingController::class, 'show']);
            });
            Route::post('bookings', [BookingController::class, 'store'])->middleware('permission:bookings,add');
            Route::post('bookings/{booking}/confirm', [BookingController::class, 'confirm'])->middleware('permission:bookings,edit');
            Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('permission:bookings,edit');

            // طلبات التأشيرات
            Route::middleware('permission:visas,view')->group(function () {
                Route::get('visa-requests', [VisaRequestController::class, 'index']);
                Route::get('visa-requests/{visaRequest}', [VisaRequestController::class, 'show']);
            });
            Route::post('visa-requests', [VisaRequestController::class, 'store'])->middleware('permission:visas,add');
            Route::post('visa-requests/{visaRequest}/documents/{type}', [VisaRequestController::class, 'uploadDocument'])->middleware('permission:visas,edit');
            Route::post('visa-requests/{visaRequest}/submit', [VisaRequestController::class, 'submit'])->middleware('permission:visas,edit');
            Route::post('visa-documents/{document}/review', [VisaDocumentController::class, 'review'])->middleware('permission:visas,review');

            // كتالوج التأشيرات للشركة (قراءة فقط)
            Route::middleware('permission:visas,view')->group(function () {
                Route::get('visa-catalog/countries', [CompanyVisaCatalogController::class, 'countries']);
                Route::get('visa-catalog/countries/{country}/types', [CompanyVisaCatalogController::class, 'types']);
                Route::get('visa-catalog/types/{type}', [CompanyVisaCatalogController::class, 'showType']);
            });
// عروض التأشيرات للشركة (السعر والمستندات الخاصة بكل شركة)
Route::middleware('permission:visas,view')->group(function () {
    Route::get('visa-offerings', [CompanyVisaOfferingController::class, 'index']);
    Route::get('visa-offerings/{offering}', [CompanyVisaOfferingController::class, 'show']);
});
Route::post('visa-offerings', [CompanyVisaOfferingController::class, 'store'])->middleware('permission:visas,add');
Route::put('visa-offerings/{offering}', [CompanyVisaOfferingController::class, 'update'])->middleware('permission:visas,edit');
Route::delete('visa-offerings/{offering}', [CompanyVisaOfferingController::class, 'destroy'])->middleware('permission:visas,edit');
            // إعدادات الشركة
            Route::get('company-profile', [CompanyProfileController::class, 'show'])->middleware('permission:settings,view');
            Route::post('company-profile', [CompanyProfileController::class, 'update'])->middleware('permission:settings,edit');
            Route::post('company-profile/bank', [CompanyProfileController::class, 'updateBank'])->middleware('permission:settings,edit');
            Route::post('company-profile/documents', [CompanyProfileController::class, 'uploadDocument'])->middleware('permission:settings,edit');

            // ===== المالية (التقارير المالية للشركة) =====
            Route::middleware('permission:finance,view')->group(function () {
                Route::get('finance', [CompanyFinanceController::class, 'index']);
                Route::get('finance/payouts', [CompanyFinanceController::class, 'payouts']);
                Route::get('finance/payouts/{payout}', [CompanyFinanceController::class, 'show'])
                    ->whereNumber('payout');
            });
        });

    // ===== Partner (إدارة موظفي الشريك) =====
    Route::middleware(['auth:sanctum', 'role:company_owner,hotel_owner'])
        ->prefix('partner')
        ->group(function () {
            Route::get('employees', [PartnerEmployeeController::class, 'index']);
            Route::post('employees', [PartnerEmployeeController::class, 'store']);
            Route::get('employees/{employee}', [PartnerEmployeeController::class, 'show']);
            Route::put('employees/{employee}', [PartnerEmployeeController::class, 'update']);
            Route::post('employees/{employee}/suspend', [PartnerEmployeeController::class, 'suspend']);
            Route::post('employees/{employee}/activate', [PartnerEmployeeController::class, 'activate']);
            Route::post('employees/{employee}/resend-invitation', [PartnerEmployeeController::class, 'resendInvitation']);
            Route::delete('employees/{employee}', [PartnerEmployeeController::class, 'destroy']);

            Route::get('roles', [PartnerEmployeeRoleController::class, 'index']);
            Route::post('roles', [PartnerEmployeeRoleController::class, 'store']);
            Route::get('roles/{employeeRole}', [PartnerEmployeeRoleController::class, 'show']);
            Route::put('roles/{employeeRole}', [PartnerEmployeeRoleController::class, 'update']);
            Route::delete('roles/{employeeRole}', [PartnerEmployeeRoleController::class, 'destroy']);
        });

    // ===== Admin =====
    Route::middleware(['auth:sanctum', 'role:admin'])
        ->prefix('admin')
        ->group(function () {

            // طلبات انضمام الشركاء
            Route::get('partner-requests', [AdminPartnerRequestController::class, 'index']);
            Route::get('partner-requests/{partnerRequest}', [AdminPartnerRequestController::class, 'show']);
            Route::post('partner-requests/{partnerRequest}/approve', [AdminPartnerRequestController::class, 'approve']);
            Route::post('partner-requests/{partnerRequest}/reject', [AdminPartnerRequestController::class, 'reject']);
          Route::get('partners/{partner}', [AdminPartnerController::class, 'show']);

            // نظرة عامة
            Route::get('dashboard', [AdminDashboardController::class, 'index']);

            // كل الحجوزات + تصدير
            Route::get('bookings', [AdminBookingController::class, 'index']);
            Route::get('bookings/export', [AdminBookingController::class, 'export']);

            // الشركاء
            Route::get('partners', [AdminPartnerController::class, 'index']);
            Route::post('partners', [AdminPartnerController::class, 'store']);
            Route::post('partners/{partner}/commission', [AdminPartnerController::class, 'commission']);
            Route::post('partners/{partner}/suspend', [AdminPartnerController::class, 'suspend']);
            Route::post('partners/{partner}/activate', [AdminPartnerController::class, 'activate']);

            // مراجعة الرحلات
            Route::post('trips/{trip}/review', [TripReviewController::class, 'review']);
            Route::get('trips', [\App\Http\Controllers\Api\V1\Admin\AdminTripController::class, 'index']);
            Route::get('trips/{trip}', [\App\Http\Controllers\Api\V1\Admin\AdminTripController::class, 'show']);
          
            // كتالوج التأشيرات (إدارة)
            Route::get('visa-catalog/countries', [VisaCatalogController::class, 'countries']);
            Route::delete('visa-catalog/types/{type}', [VisaCatalogController::class, 'destroyType']);
            Route::post('visa-catalog/countries', [VisaCatalogController::class, 'storeCountry']);
            Route::get('visa-catalog/countries/{country}/types', [VisaCatalogController::class, 'types']);
            Route::post('visa-catalog/countries/{country}/types', [VisaCatalogController::class, 'storeType']);
            Route::put('visa-catalog/types/{type}', [VisaCatalogController::class, 'updateType']);
            Route::post('visa-catalog/countries/{country}/responsible-partner', [VisaCatalogController::class, 'setResponsiblePartner']);
            Route::post('visa-catalog/types/{type}/documents', [VisaCatalogController::class, 'storeDocument']);
            Route::post('visa-catalog/documents/{document}/toggle', [VisaCatalogController::class, 'toggleDocument']);
            Route::post('visa-catalog/types/{type}/documents/reorder', [VisaCatalogController::class, 'reorderDocuments']);
            Route::delete('visa-catalog/documents/{document}', [VisaCatalogController::class, 'destroyDocument']);
            Route::post('visa-catalog/countries/{country}', [VisaCatalogController::class, 'updateCountry']);
            Route::delete('visa-catalog/countries/{country}', [VisaCatalogController::class, 'destroyCountry']);
          
            // شرائح eSIM
            Route::get('esim', [EsimController::class, 'index']);
            Route::post('esim/sync', [EsimController::class, 'sync']);
            Route::post('esim/margin', [EsimController::class, 'margin']);
            Route::post('esim/packages', [EsimController::class, 'store']);
            Route::post('esim/packages/{package}/publish', [EsimController::class, 'togglePublish']);
            Route::post('esim/sell', [EsimController::class, 'sell']);
                        Route::put('esim/packages/{package}', [EsimController::class, 'update']);
            Route::delete('esim/packages/{package}', [EsimController::class, 'destroy']);       
                
            // الموظفون (إدارة Traway)
            Route::get('employees', [AdminEmployeeController::class, 'index'])->middleware('permission:employees,view');
            Route::post('employees', [AdminEmployeeController::class, 'store'])->middleware('permission:employees,add');
            Route::get('employees/{employee}', [AdminEmployeeController::class, 'show'])->middleware('permission:employees,view');
            Route::put('employees/{employee}', [AdminEmployeeController::class, 'update'])->middleware('permission:employees,edit');
            Route::post('employees/{employee}/suspend', [AdminEmployeeController::class, 'suspend'])->middleware('permission:employees,edit');
            Route::post('employees/{employee}/activate', [AdminEmployeeController::class, 'activate'])->middleware('permission:employees,edit');
            Route::post('employees/{employee}/resend-invitation', [AdminEmployeeController::class, 'resendInvitation']);
            Route::delete('employees/{employee}', [AdminEmployeeController::class, 'destroy'])->middleware('permission:employees,delete');

            // الأدوار والصلاحيات
            Route::get('roles', [AdminEmployeeRoleController::class, 'index'])->middleware('permission:roles,view');
            Route::post('roles', [AdminEmployeeRoleController::class, 'store'])->middleware('permission:roles,add');
            Route::get('roles/{employeeRole}', [AdminEmployeeRoleController::class, 'show'])->middleware('permission:roles,view');
            Route::put('roles/{employeeRole}', [AdminEmployeeRoleController::class, 'update'])->middleware('permission:roles,edit');
            Route::delete('roles/{employeeRole}', [AdminEmployeeRoleController::class, 'destroy'])->middleware('permission:roles,delete');

            // ===== العملاء =====
            Route::middleware('permission:customers,view')->group(function () {
                Route::get('customers', [AdminCustomerController::class, 'index']);
                Route::get('customers/export', [AdminCustomerController::class, 'export']);
                Route::get('customers/{customer}', [AdminCustomerController::class, 'show']);
            });
            Route::post('customers/{customer}/suspend', [AdminCustomerController::class, 'suspend'])->middleware('permission:customers,edit');
            Route::post('customers/{customer}/activate', [AdminCustomerController::class, 'activate'])->middleware('permission:customers,edit');
            Route::post('customers/{customer}/approve-deletion', [AdminCustomerController::class, 'approveDeletion'])->middleware('permission:customers,delete');
            Route::post('customers/{customer}/reject-deletion', [AdminCustomerController::class, 'rejectDeletion'])->middleware('permission:customers,edit');

            // ===== المالية والعمولات =====
            Route::middleware('permission:finance,view')->group(function () {
                Route::get('finance', [AdminFinanceController::class, 'index']);
                Route::get('finance/payouts', [AdminFinanceController::class, 'payouts']);
            });
            Route::post('finance/payouts', [AdminFinanceController::class, 'storePayout'])->middleware('permission:finance,add');
            Route::post('finance/payouts/{payout}/paid', [AdminFinanceController::class, 'markPaid'])->middleware('permission:finance,approve');
            Route::post('finance/payouts/{payout}/cancel', [AdminFinanceController::class, 'cancelPayout'])->middleware('permission:finance,edit');

            // ===== العروض والوجهات =====
            Route::middleware('permission:customers,view')->group(function () {
                Route::get('offers', [AdminOfferController::class, 'index']);
                Route::get('offers/packages', [AdminOfferController::class, 'packages']);
            });
            Route::post('offers/promotions', [AdminOfferController::class, 'storePromotion'])->middleware('permission:customers,add');
            Route::put('offers/promotions/{promotion}', [AdminOfferController::class, 'updatePromotion'])->middleware('permission:customers,edit');
            Route::delete('offers/promotions/{promotion}', [AdminOfferController::class, 'deletePromotion'])->middleware('permission:customers,delete');
            Route::post('offers/promo-codes', [AdminOfferController::class, 'storePromoCode'])->middleware('permission:customers,add');
            Route::put('offers/promo-codes/{promoCode}', [AdminOfferController::class, 'updatePromoCode'])->middleware('permission:customers,edit');
            Route::delete('offers/promo-codes/{promoCode}', [AdminOfferController::class, 'deletePromoCode'])->middleware('permission:customers,delete');
            Route::post('offers/packages', [AdminOfferController::class, 'storePackage'])->middleware('permission:customers,add');
            Route::put('offers/packages/{package}', [AdminOfferController::class, 'updatePackage'])->middleware('permission:customers,edit');
            Route::delete('offers/packages/{package}', [AdminOfferController::class, 'deletePackage'])->middleware('permission:customers,delete');

            // ===== إعدادات المنصة =====
            Route::get('platform-settings', [PlatformSettingController::class, 'index']);
            Route::put('platform-settings', [PlatformSettingController::class, 'update']);
        });
});