<?php

use App\Http\Controllers\Api\V1\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Api\V1\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Api\V1\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Api\V1\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\DeletionRequestController as AdminDeletionRequestController;
use App\Http\Controllers\Api\V1\Admin\EsimOrderController as AdminEsimOrderController;
use App\Http\Controllers\Api\V1\Admin\EsimPackageController as AdminEsimPackageController;
use App\Http\Controllers\Api\V1\Admin\FinanceReportController as AdminFinanceReportController;
use App\Http\Controllers\Api\V1\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Api\V1\Admin\OrganizationDocumentController as AdminOrganizationDocumentController;
use App\Http\Controllers\Api\V1\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Api\V1\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Api\V1\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Api\V1\Admin\PermissionController as AdminPermissionController;
use App\Http\Controllers\Api\V1\Admin\RefundController as AdminRefundController;
use App\Http\Controllers\Api\V1\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Api\V1\Admin\SettlementController as AdminSettlementController;
use App\Http\Controllers\Api\V1\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Api\V1\Admin\TourController as AdminTourController;
use App\Http\Controllers\Api\V1\Admin\UserManagementController as AdminUserController;
use App\Http\Controllers\Api\V1\Admin\VisaApplicationController as AdminVisaApplicationController;
use App\Http\Controllers\Api\V1\Admin\VisaOfferingController as AdminVisaOfferingController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\PhoneVerificationController;
use App\Http\Controllers\Api\V1\Auth\SocialAuthController;
use App\Http\Controllers\Api\V1\Company\BookingController as CompanyBookingController;
use App\Http\Controllers\Api\V1\Company\DashboardController as CompanyDashboardController;
use App\Http\Controllers\Api\V1\Company\SettingsController as CompanySettingsController;
use App\Http\Controllers\Api\V1\Company\TeamController as CompanyTeamController;
use App\Http\Controllers\Api\V1\Company\TourController as CompanyTourController;
use App\Http\Controllers\Api\V1\Company\VisaRequestController;
use App\Http\Controllers\Api\V1\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Api\V1\Customer\CheckoutController as CustomerCheckoutController;
use App\Http\Controllers\Api\V1\Customer\ContentController as CustomerContentController;
use App\Http\Controllers\Api\V1\Customer\DeletionRequestController as CustomerDeletionRequestController;
use App\Http\Controllers\Api\V1\Customer\DeviceController as CustomerDeviceController;
use App\Http\Controllers\Api\V1\Customer\DiscoveryController;
use App\Http\Controllers\Api\V1\Customer\DocumentController as CustomerDocumentController;
use App\Http\Controllers\Api\V1\Customer\EsimController as CustomerEsimController;
use App\Http\Controllers\Api\V1\Customer\FavoriteController;
use App\Http\Controllers\Api\V1\Customer\FlightController;
use App\Http\Controllers\Api\V1\Customer\LocationController as CustomerLocationController;
use App\Http\Controllers\Api\V1\Customer\NavigationController as CustomerNavigationController;
use App\Http\Controllers\Api\V1\Customer\NotificationController as CustomerNotificationController;
use App\Http\Controllers\Api\V1\Customer\NotificationPreferenceController as CustomerNotificationPreferenceController;
use App\Http\Controllers\Api\V1\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Api\V1\Customer\PaymentMethodController;
use App\Http\Controllers\Api\V1\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\Api\V1\Customer\SearchHistoryController as CustomerSearchHistoryController;
use App\Http\Controllers\Api\V1\Customer\SupportController as CustomerSupportController;
use App\Http\Controllers\Api\V1\Customer\TravelerController as CustomerTravelerController;
use App\Http\Controllers\Api\V1\Customer\VisaController as CustomerVisaController;
use App\Http\Controllers\Api\V1\Finance\PartnerPayoutController;
use App\Http\Controllers\Api\V1\Finance\PartnerSettlementController;
use App\Http\Controllers\Api\V1\Finance\PayoutAccountController;
use App\Http\Controllers\Api\V1\Hotel\HotelBookingController;
use App\Http\Controllers\Api\V1\Hotel\HotelController;
use App\Http\Controllers\Api\V1\Hotel\HotelReportController;
use App\Http\Controllers\Api\V1\Hotel\RoomRateController;
use App\Http\Controllers\Api\V1\Hotel\RoomTypeController;
use App\Http\Controllers\Api\V1\Organization\InvitationController;
use App\Http\Controllers\Api\V1\Organization\MembershipController;
use App\Http\Controllers\Api\V1\Organization\NotificationController as OrganizationNotificationController;
use App\Http\Controllers\Api\V1\Organization\OrganizationApplicationController;
use App\Http\Controllers\Api\V1\Organization\OrganizationController;
use App\Http\Controllers\Api\V1\Organization\OrganizationDocumentController;
use App\Http\Controllers\Api\V1\Organization\OrganizationRoleController;
use App\Http\Controllers\Api\V1\Organization\RoleTemplateController;
use App\Http\Controllers\Api\V1\Profile\ProfileController;
use App\Http\Controllers\Api\V1\Webhooks\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Public discovery, authenticated customer/partner/platform routes and the
| provider webhook intake. Tenant routes carry {organization} and run the
| `tenant` middleware; platform routes run `platform.staff:<permission>`.
|
*/

Route::prefix('v1')->group(function (): void {

    /*
    |--------------------------------------------------------------------------
    | Public authentication
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:6,1');
        Route::post('verify-registration', [AuthController::class, 'verifyRegistration'])->middleware('throttle:10,1');
        Route::post('resend-registration', [AuthController::class, 'resendRegistration'])->middleware('throttle:3,1');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');

        Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:6,1');
        Route::post('password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1');

        Route::get('social/{provider}/redirect', [SocialAuthController::class, 'redirect']);
        Route::get('social/{provider}/callback', [SocialAuthController::class, 'callback']);
    });

    /*
    |--------------------------------------------------------------------------
    | Public catalogue
    |--------------------------------------------------------------------------
    */
    Route::get('tours', [DiscoveryController::class, 'tours']);
    Route::get('tours/{tour}', [DiscoveryController::class, 'tour'])->whereNumber('tour');

    Route::get('hotels', [DiscoveryController::class, 'hotels']);
    Route::get('hotels/{hotel}', [DiscoveryController::class, 'hotel'])->whereNumber('hotel');

    Route::get('visa-offerings', [DiscoveryController::class, 'visaOfferings']);
    Route::get('visa-offerings/{offering}', [DiscoveryController::class, 'visaOffering'])->whereNumber('offering');

    Route::get('esim-packages', [DiscoveryController::class, 'esimPackages']);
    Route::get('esim-packages/{package}', [DiscoveryController::class, 'esimPackage'])->whereNumber('package');

    Route::get('search', [DiscoveryController::class, 'search']);

    Route::get('offers', [CustomerContentController::class, 'offers']);
    Route::get('featured-destinations', [CustomerContentController::class, 'destinations']);
    Route::get('faq', [CustomerContentController::class, 'faqs']);
    Route::get('legal/{type}', [CustomerContentController::class, 'legal'])
        ->where('type', 'terms|privacy');
    Route::get('locations', [CustomerLocationController::class, 'index']);

    Route::get('reviews', [CustomerReviewController::class, 'index']);

    /*
    |--------------------------------------------------------------------------
    | Provider webhooks (signature verified in the payment service)
    |--------------------------------------------------------------------------
    */
    Route::post('payments/webhook/{provider}', [PaymentWebhookController::class, 'handle']);

    /* Partner onboarding is public: the landing form has no account yet, and
       the activation link carries its own one-time token. */
    Route::post('organization-applications', [OrganizationApplicationController::class, 'store'])
        ->middleware('throttle:6,1');
    Route::post('organization-applications/activate', [OrganizationApplicationController::class, 'activate'])
        ->middleware('throttle:10,1');

    /*
    |--------------------------------------------------------------------------
    | Authenticated API
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {

        /* ---- Session ---- */
        Route::prefix('auth')->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('switch-organization', [AuthController::class, 'switchOrganization']);
            Route::get('me', [AuthController::class, 'me']);

            Route::post('phone/send', [PhoneVerificationController::class, 'send']);
            Route::post('phone/verify', [PhoneVerificationController::class, 'verify']);

            Route::post('email/send', [EmailVerificationController::class, 'send']);
            Route::post('email/verify', [EmailVerificationController::class, 'verify']);
        });

        /* ---- App navigation / bootstrap ---- */
        Route::get('navigation', [CustomerNavigationController::class, 'show']);

        /* ---- Profile ---- */
        Route::prefix('profile')->group(function (): void {
            Route::get('/', [ProfileController::class, 'show']);
            Route::patch('/', [ProfileController::class, 'update']);
            Route::put('/password', [ProfileController::class, 'updatePassword']);
            Route::delete('/', [ProfileController::class, 'destroy']);

            Route::get('deletion-request', [CustomerDeletionRequestController::class, 'show']);
            Route::post('deletion-request', [CustomerDeletionRequestController::class, 'store']);
            Route::delete('deletion-request', [CustomerDeletionRequestController::class, 'destroy']);
        });

        /* ---- Organizations ---- */
        Route::apiResource('organizations', OrganizationController::class);

        Route::post(
            'organizations/{organization}/transfer-ownership',
            [OrganizationController::class, 'transferOwnership']
        )->middleware('tenant');

        Route::post('invitations/{token}/accept', [InvitationController::class, 'accept']);
        Route::post('invitations/{token}/decline', [InvitationController::class, 'decline']);

        Route::middleware('platform.staff:platform.roles.view')->group(function (): void {
            Route::get('role-templates', [RoleTemplateController::class, 'index']);
            Route::get('role-templates/{roleTemplate}', [RoleTemplateController::class, 'show'])->whereNumber('roleTemplate');
        });

        Route::middleware('platform.staff:platform.roles.manage')->group(function (): void {
            Route::post('role-templates', [RoleTemplateController::class, 'store']);
            Route::patch('role-templates/{roleTemplate}', [RoleTemplateController::class, 'update'])->whereNumber('roleTemplate');
            Route::delete('role-templates/{roleTemplate}', [RoleTemplateController::class, 'destroy'])->whereNumber('roleTemplate');
        });

        Route::apiResource('organization-applications', OrganizationApplicationController::class)
            ->only(['index', 'show'])
            ->parameters(['organization-applications' => 'application']);
        Route::post(
            'organization-applications/{application}/approve',
            [OrganizationApplicationController::class, 'approve']
        );
        Route::post(
            'organization-applications/{application}/reject',
            [OrganizationApplicationController::class, 'reject']
        );

        /*
        |----------------------------------------------------------------------
        | Tenant-scoped routes
        |----------------------------------------------------------------------
        */
        Route::prefix('organizations/{organization}')
            ->middleware('tenant')
            ->group(function (): void {

                Route::get('notifications', [OrganizationNotificationController::class, 'index']);
                Route::get('notifications/unread-count', [OrganizationNotificationController::class, 'unreadCount']);
                Route::post('notifications/read-all', [OrganizationNotificationController::class, 'markAllRead']);
                Route::post('notifications/{notification}/read', [OrganizationNotificationController::class, 'markRead']);

                Route::get('roles', [OrganizationRoleController::class, 'index']);
                Route::get('roles/templates', [OrganizationRoleController::class, 'templates']);
                Route::get('roles/{role}', [OrganizationRoleController::class, 'show'])->whereNumber('role');
                Route::post('roles', [OrganizationRoleController::class, 'store']);
                Route::patch('roles/{role}', [OrganizationRoleController::class, 'update'])->whereNumber('role');
                Route::put('roles/{role}/permissions', [OrganizationRoleController::class, 'syncPermissions'])->whereNumber('role');
                Route::delete('roles/{role}', [OrganizationRoleController::class, 'destroy'])->whereNumber('role');

                /* ---- Legal documents (payout eligibility) ---- */
                Route::get('documents', [OrganizationDocumentController::class, 'index']);
                Route::post('documents', [OrganizationDocumentController::class, 'store']);
                Route::get('documents/{document}', [OrganizationDocumentController::class, 'show'])->whereNumber('document');
                Route::get('documents/{document}/download', [OrganizationDocumentController::class, 'download'])->whereNumber('document');
                Route::delete('documents/{document}', [OrganizationDocumentController::class, 'destroy'])->whereNumber('document');

                /* ---- Members ---- */
                Route::get('members', [MembershipController::class, 'index']);
                Route::get('members/{membership}', [MembershipController::class, 'show'])
                    ->whereNumber('membership');
                Route::patch('members/{membership}', [MembershipController::class, 'update'])
                    ->whereNumber('membership');
                Route::patch('members/{membership}/role', [MembershipController::class, 'updateRole'])
                    ->whereNumber('membership');
                Route::patch('members/{membership}/scopes', [MembershipController::class, 'updateScopes'])
                    ->whereNumber('membership');
                Route::post('members/{membership}/permissions', [MembershipController::class, 'grantPermission'])
                    ->whereNumber('membership');
                Route::delete('members/{membership}/permissions/{permission}', [MembershipController::class, 'revokePermission'])
                    ->whereNumber('membership');
                Route::post('members/{membership}/suspend', [MembershipController::class, 'suspend'])
                    ->whereNumber('membership');
                Route::post('members/{membership}/reinstate', [MembershipController::class, 'reinstate'])
                    ->whereNumber('membership');
                Route::delete('members/{membership}', [MembershipController::class, 'remove'])
                    ->whereNumber('membership');

                /* ---- Invitations ---- */
                Route::get('invitations', [InvitationController::class, 'index']);
                Route::post('invitations', [InvitationController::class, 'store']);
                Route::post('invitations/{invitationId}/resend', [InvitationController::class, 'resend'])
                    ->whereNumber('invitationId');
                Route::delete('invitations/{invitationId}', [InvitationController::class, 'revoke'])
                    ->whereNumber('invitationId');

                /* ---- Hotel portal ---- */
                Route::get('hotels', [HotelController::class, 'index']);
                Route::post('hotels', [HotelController::class, 'store']);
                Route::get('hotels/{hotel}', [HotelController::class, 'show'])->whereNumber('hotel');
                Route::patch('hotels/{hotel}', [HotelController::class, 'update'])->whereNumber('hotel');
                Route::get('hotels/{hotel}/readiness', [HotelController::class, 'readiness'])->whereNumber('hotel');
                Route::post('hotels/{hotel}/publish', [HotelController::class, 'publish'])->whereNumber('hotel');
                Route::post('hotels/{hotel}/unpublish', [HotelController::class, 'unpublish'])->whereNumber('hotel');

                Route::prefix('hotels/{hotel}/room-types')
                    ->whereNumber('hotel')
                    ->group(function (): void {
                        Route::get('/', [RoomTypeController::class, 'index']);
                        Route::post('/', [RoomTypeController::class, 'store']);
                        Route::get('{roomType}', [RoomTypeController::class, 'show'])->whereNumber('roomType');
                        Route::patch('{roomType}', [RoomTypeController::class, 'update'])->whereNumber('roomType');
                        Route::delete('{roomType}', [RoomTypeController::class, 'destroy'])->whereNumber('roomType');
                        Route::get('{roomType}/calendar', [RoomRateController::class, 'calendar'])->whereNumber('roomType');
                        Route::put('{roomType}/calendar', [RoomRateController::class, 'bulkUpdate'])->whereNumber('roomType');
                    });

                Route::get('hotel-bookings', [HotelBookingController::class, 'index']);
                Route::get('hotel-bookings/export', [HotelBookingController::class, 'export']);
                Route::get('hotel-bookings/{booking}', [HotelBookingController::class, 'show'])->whereNumber('booking');
                Route::post('hotel-bookings/{booking}/check-in', [HotelBookingController::class, 'checkIn'])->whereNumber('booking');
                Route::post('hotel-bookings/{booking}/check-out', [HotelBookingController::class, 'checkOut'])->whereNumber('booking');

                Route::get('hotel-reports/overview', [HotelReportController::class, 'overview']);
                Route::get('hotel-reports/summary', [HotelReportController::class, 'summary']);
                Route::get('hotel-reports/export', [HotelReportController::class, 'export']);

                /* ---- Partner finance ---- */
                Route::get('settlements', [PartnerSettlementController::class, 'index']);
                Route::get('settlements/summary', [PartnerSettlementController::class, 'summary']);
                Route::get('settlements/export', [PartnerSettlementController::class, 'export']);
                Route::get('settlements/{settlement}', [PartnerSettlementController::class, 'show'])
                    ->whereNumber('settlement');
                Route::get('settlements/{settlement}/entries', [PartnerSettlementController::class, 'entries'])
                    ->whereNumber('settlement');

                Route::get('payouts/available', [PartnerPayoutController::class, 'available']);
                Route::get('payouts', [PartnerPayoutController::class, 'index']);
                Route::post('payouts', [PartnerPayoutController::class, 'store']);
                Route::get('payouts/{payout}', [PartnerPayoutController::class, 'show'])->whereNumber('payout');
                Route::post('payouts/{payout}/cancel', [PartnerPayoutController::class, 'cancel'])->whereNumber('payout');

                Route::get('payout-accounts', [PayoutAccountController::class, 'index']);
                Route::post('payout-accounts', [PayoutAccountController::class, 'store']);
                Route::patch('payout-accounts/{account}', [PayoutAccountController::class, 'update'])->whereNumber('account');
                Route::post('payout-accounts/{account}/default', [PayoutAccountController::class, 'makeDefault'])->whereNumber('account');
                Route::delete('payout-accounts/{account}', [PayoutAccountController::class, 'destroy'])->whereNumber('account');
                Route::post('payout-accounts/{account}/verify', [PayoutAccountController::class, 'verify'])->whereNumber('account');
            });

        /*
        |----------------------------------------------------------------------
        | Company workspace (tenant resolved from the bound token)
        |----------------------------------------------------------------------
        */
        Route::prefix('company')->group(function (): void {
            Route::get('dashboard', [CompanyDashboardController::class, 'show']);

            Route::get('bookings', [CompanyBookingController::class, 'index']);
            Route::get('bookings/export', [CompanyBookingController::class, 'export']);
            Route::get('bookings/{booking}', [CompanyBookingController::class, 'show'])->whereNumber('booking');
            Route::post('bookings/{booking}/cancel', [CompanyBookingController::class, 'cancel'])->whereNumber('booking');

            Route::get('visa-requests', [VisaRequestController::class, 'index']);
            Route::get('visa-requests/{application}', [VisaRequestController::class, 'show'])
                ->whereNumber('application');
            Route::get('visa-requests/{application}/documents/{document}/download', [VisaRequestController::class, 'downloadDocument'])
                ->whereNumber('application')->whereNumber('document');
            Route::post('visa-requests/{application}/documents/{document}/review', [VisaRequestController::class, 'reviewDocument'])
                ->whereNumber('application')->whereNumber('document');
            Route::get('visa-requests/{application}/messages', [VisaRequestController::class, 'messages'])
                ->whereNumber('application');
            Route::post('visa-requests/{application}/messages', [VisaRequestController::class, 'sendMessage'])
                ->whereNumber('application');

            Route::get('tours', [CompanyTourController::class, 'index']);
            Route::post('tours', [CompanyTourController::class, 'store']);
            Route::get('tours/{tour}', [CompanyTourController::class, 'show'])->whereNumber('tour');
            Route::patch('tours/{tour}', [CompanyTourController::class, 'update'])->whereNumber('tour');
            Route::delete('tours/{tour}', [CompanyTourController::class, 'destroy'])->whereNumber('tour');
            Route::post('tours/{tour}/submit', [CompanyTourController::class, 'submit'])->whereNumber('tour');
            Route::put('tours/{tour}/itinerary', [CompanyTourController::class, 'setItinerary'])->whereNumber('tour');
            Route::put('tours/{tour}/inclusions', [CompanyTourController::class, 'setInclusions'])->whereNumber('tour');
            Route::post('tours/{tour}/departures', [CompanyTourController::class, 'storeDeparture'])->whereNumber('tour');
            Route::patch('tours/{tour}/departures/{departure}', [CompanyTourController::class, 'updateDeparture'])
                ->whereNumber('tour')->whereNumber('departure');
            Route::delete('tours/{tour}/departures/{departure}', [CompanyTourController::class, 'destroyDeparture'])
                ->whereNumber('tour')->whereNumber('departure');

            Route::post('tours/{tour}/pickup-points', [CompanyTourController::class, 'storePickupPoint'])->whereNumber('tour');
            Route::patch('tours/{tour}/pickup-points/{pickupPoint}', [CompanyTourController::class, 'updatePickupPoint'])
                ->whereNumber('tour')->whereNumber('pickupPoint');
            Route::delete('tours/{tour}/pickup-points/{pickupPoint}', [CompanyTourController::class, 'destroyPickupPoint'])
                ->whereNumber('tour')->whereNumber('pickupPoint');
            Route::post('tours/{tour}/media', [CompanyTourController::class, 'storeMedia'])->whereNumber('tour');

            Route::get('team', [CompanyTeamController::class, 'index']);
            Route::get('team/{membership}', [CompanyTeamController::class, 'show'])->whereNumber('membership');
            Route::post('team/{membership}/suspend', [CompanyTeamController::class, 'suspend'])->whereNumber('membership');
            Route::post('team/{membership}/reinstate', [CompanyTeamController::class, 'reinstate'])->whereNumber('membership');
            Route::delete('team/{membership}', [CompanyTeamController::class, 'remove'])->whereNumber('membership');

            Route::get('settings', [CompanySettingsController::class, 'show']);
            Route::patch('settings', [CompanySettingsController::class, 'update']);
        });

        /*
        |----------------------------------------------------------------------
        | Customer area
        |----------------------------------------------------------------------
        */
        Route::prefix('checkout-sessions')->group(function (): void {
            Route::get('/', [CustomerCheckoutController::class, 'index']);
            Route::post('/', [CustomerCheckoutController::class, 'store']);
            Route::get('{checkout}', [CustomerCheckoutController::class, 'show']);
            Route::post('{checkout}/revalidate', [CustomerCheckoutController::class, 'revalidate']);
            Route::post('{checkout}/accept-price', [CustomerCheckoutController::class, 'acceptPrice']);
            Route::post('{checkout}/start', [CustomerCheckoutController::class, 'start']);
            Route::post('{checkout}/abandon', [CustomerCheckoutController::class, 'abandon']);
        });

        Route::get('bookings', [CustomerBookingController::class, 'index']);
        Route::get('bookings/{booking}', [CustomerBookingController::class, 'show']);
        Route::post('bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel']);
        Route::get('bookings/{booking}/refunds', [CustomerBookingController::class, 'refunds']);
        Route::post('bookings/{booking}/refunds', [CustomerBookingController::class, 'requestRefund']);

        Route::post('bookings/{booking}/payments', [CustomerPaymentController::class, 'store']);
        Route::get('bookings/{booking}/cancellation-preview', [CustomerBookingController::class, 'cancellationPreview']);
        Route::get('payments', [CustomerPaymentController::class, 'index']);
        Route::get('payments/summary', [CustomerPaymentController::class, 'summary']);
        Route::get('payments/{payment}', [CustomerPaymentController::class, 'show']);

        Route::apiResource('travelers', CustomerTravelerController::class);
        Route::apiResource('documents', CustomerDocumentController::class)->only(['index', 'store', 'destroy']);

        Route::get('devices', [CustomerDeviceController::class, 'index']);
        Route::post('devices', [CustomerDeviceController::class, 'store']);
        Route::delete('devices/{device}', [CustomerDeviceController::class, 'destroy'])->whereNumber('device');

        Route::get('payment-methods', [PaymentMethodController::class, 'index']);
        Route::post('payment-methods', [PaymentMethodController::class, 'store']);
        Route::post('payment-methods/{paymentMethod}/default', [PaymentMethodController::class, 'makeDefault']);
        Route::delete('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy']);

        Route::get('favorites', [FavoriteController::class, 'index']);
        Route::post('favorites', [FavoriteController::class, 'store']);
        Route::delete('favorites/{favorite}', [FavoriteController::class, 'destroy']);

        Route::get('search/history', [CustomerSearchHistoryController::class, 'index']);
        Route::post('search/history', [CustomerSearchHistoryController::class, 'store']);
        Route::get('search/popular', [CustomerSearchHistoryController::class, 'popular']);
        Route::delete('search/history', [CustomerSearchHistoryController::class, 'clear']);
        Route::delete('search/history/{savedSearch}', [CustomerSearchHistoryController::class, 'destroy'])
            ->whereNumber('savedSearch');

        Route::get('my-reviews', [CustomerReviewController::class, 'mine']);
        Route::post('reviews', [CustomerReviewController::class, 'store']);

        Route::get('notifications', [CustomerNotificationController::class, 'index']);
        Route::get('notifications/unread-count', [CustomerNotificationController::class, 'unreadCount']);
        Route::get('notification-preferences', [CustomerNotificationPreferenceController::class, 'show']);
        Route::put('notification-preferences', [CustomerNotificationPreferenceController::class, 'update']);
        Route::post('notifications/read-all', [CustomerNotificationController::class, 'markAllRead']);
        Route::get('notifications/{notification}', [CustomerNotificationController::class, 'show']);
        Route::delete('notifications/{notification}', [CustomerNotificationController::class, 'destroy']);
        Route::post('notifications/{notification}/read', [CustomerNotificationController::class, 'markRead']);

        Route::get('support/tickets', [CustomerSupportController::class, 'index']);
        Route::post('support/tickets', [CustomerSupportController::class, 'store']);
        Route::get('support/tickets/{ticket}', [CustomerSupportController::class, 'show'])->whereNumber('ticket');
        Route::post('support/tickets/{ticket}/reply', [CustomerSupportController::class, 'reply'])->whereNumber('ticket');

        Route::get('visa-applications', [CustomerVisaController::class, 'index']);
        Route::get('visa-applications/{application}', [CustomerVisaController::class, 'show']);
        Route::post('visa-applications/{application}/documents', [CustomerVisaController::class, 'uploadDocument']);
        Route::delete('visa-applications/{application}/documents/{document}', [CustomerVisaController::class, 'destroyDocument'])
            ->whereNumber('application')->whereNumber('document');
        Route::post('visa-applications/{application}/cancel', [CustomerVisaController::class, 'cancel'])->whereNumber('application');

        Route::get('esim/orders', [CustomerEsimController::class, 'index']);
        Route::get('esim/orders/{order}', [CustomerEsimController::class, 'show']);

        Route::get('flights/search', [FlightController::class, 'search']);
        Route::get('flights/bookings', [FlightController::class, 'index']);
        Route::get('flights/bookings/{booking}', [FlightController::class, 'show']);

        /*
        |----------------------------------------------------------------------
        | Platform administration
        |----------------------------------------------------------------------
        */
        Route::prefix('admin')->group(function (): void {

            /* ---- Overview ---- */
            Route::middleware('platform.staff:platform.overview.view')->group(function (): void {
                Route::get('overview', [AdminOverviewController::class, 'show']);
            });

            /* ---- Partners (D08/D10) ---- */
            Route::middleware('platform.staff:platform.partners.view')->group(function (): void {
                Route::get('partners', [AdminPartnerController::class, 'index']);
                Route::get('partners/{organization}', [AdminPartnerController::class, 'show'])->whereNumber('organization');
            });

            Route::middleware('platform.staff:platform.partners.create')->group(function (): void {
                Route::post('partners', [AdminPartnerController::class, 'store']);
            });

            Route::middleware('platform.staff:platform.partners.update')->group(function (): void {
                Route::patch('partners/{organization}/commission', [AdminPartnerController::class, 'updateCommission'])
                    ->whereNumber('organization');
                Route::put('partners/{organization}/services', [AdminPartnerController::class, 'updateServices'])
                    ->whereNumber('organization');
                Route::put('partners/{organization}/visa-countries', [AdminPartnerController::class, 'updateVisaCountries'])
                    ->whereNumber('organization');
            });

            Route::middleware('platform.staff:platform.partners.suspend')->group(function (): void {
                Route::post('partners/{organization}/suspend', [AdminPartnerController::class, 'suspend'])
                    ->whereNumber('organization');
                Route::post('partners/{organization}/reinstate', [AdminPartnerController::class, 'reinstate'])
                    ->whereNumber('organization');
            });

            /* ---- Platform coupons ---- */
            Route::middleware('platform.staff:platform.coupons.view')->group(function (): void {
                Route::get('coupons', [AdminCouponController::class, 'index']);
                Route::get('coupons/{coupon}', [AdminCouponController::class, 'show'])->whereNumber('coupon');
            });

            Route::middleware('platform.staff:platform.coupons.manage')->group(function (): void {
                Route::post('coupons', [AdminCouponController::class, 'store']);
                Route::patch('coupons/{coupon}', [AdminCouponController::class, 'update'])->whereNumber('coupon');
                Route::post('coupons/{coupon}/deactivate', [AdminCouponController::class, 'deactivate'])->whereNumber('coupon');
            });

            /* ---- Tour review and publishing (D21 platform hand-off) ---- */
            Route::middleware('platform.staff:platform.tours.view')->group(function (): void {
                Route::get('tours', [AdminTourController::class, 'index']);
                Route::get('tours/{tour}', [AdminTourController::class, 'show'])->whereNumber('tour');
            });

            Route::middleware('platform.staff:platform.tours.review')->group(function (): void {
                Route::post('tours/{tour}/approve', [AdminTourController::class, 'approve'])->whereNumber('tour');
                Route::post('tours/{tour}/reject', [AdminTourController::class, 'reject'])->whereNumber('tour');
            });

            Route::middleware('platform.staff:platform.tours.publish')->group(function (): void {
                Route::post('tours/{tour}/publish', [AdminTourController::class, 'publish'])->whereNumber('tour');
                Route::post('tours/{tour}/unpublish', [AdminTourController::class, 'unpublish'])->whereNumber('tour');
            });

            /* ---- All bookings ---- */
            Route::middleware('platform.staff:platform.bookings.view')->group(function (): void {
                Route::get('bookings', [AdminBookingController::class, 'index']);
                Route::get('bookings/{booking}', [AdminBookingController::class, 'show'])->whereNumber('booking');
            });

            Route::middleware('platform.staff:platform.bookings.export')->group(function (): void {
                Route::get('bookings-export', [AdminBookingController::class, 'export']);
            });

            /* ---- Settlements ---- */
            Route::middleware('platform.staff:platform.finance.view')->group(function (): void {
                Route::get('settlements', [AdminSettlementController::class, 'index']);
                Route::get('settlements/kpis', [AdminSettlementController::class, 'kpis']);
                Route::get('settlements/export', [AdminSettlementController::class, 'export']);
                Route::get('settlements/{settlement}', [AdminSettlementController::class, 'show'])->whereNumber('settlement');

                Route::get('payouts', [AdminPayoutController::class, 'index']);
                Route::get('payouts/kpis', [AdminPayoutController::class, 'kpis']);
                Route::get('payouts/{payout}', [AdminPayoutController::class, 'show'])->whereNumber('payout');

                Route::get('refunds', [AdminRefundController::class, 'index']);
                Route::get('refunds/{refund}', [AdminRefundController::class, 'show'])->whereNumber('refund');

                Route::get('payments', [AdminPaymentController::class, 'index']);
                Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])->whereNumber('payment');

                Route::get('finance/tax-report', [AdminFinanceReportController::class, 'taxReport']);
                Route::get('finance/summary', [AdminFinanceReportController::class, 'summary']);
            });

            Route::middleware('platform.staff:platform.finance.settlements.execute')->group(function (): void {
                Route::post('settlements/compute', [AdminSettlementController::class, 'compute']);
                Route::post('settlements/{settlement}/recompute', [AdminSettlementController::class, 'recompute'])->whereNumber('settlement');
                Route::post('settlements/{settlement}/submit', [AdminSettlementController::class, 'submit'])->whereNumber('settlement');
                Route::post('settlements/{settlement}/transferred', [AdminSettlementController::class, 'markTransferred'])->whereNumber('settlement');
                Route::post('settlements/{settlement}/failed', [AdminSettlementController::class, 'markFailed'])->whereNumber('settlement');

                Route::post('payouts/{payout}/approve', [AdminPayoutController::class, 'approve'])->whereNumber('payout');
                Route::post('payouts/{payout}/reject', [AdminPayoutController::class, 'reject'])->whereNumber('payout');
                Route::post('payouts/{payout}/processing', [AdminPayoutController::class, 'startProcessing'])->whereNumber('payout');
                Route::post('payouts/{payout}/transferred', [AdminPayoutController::class, 'markTransferred'])->whereNumber('payout');
                Route::post('payouts/{payout}/failed', [AdminPayoutController::class, 'markFailed'])->whereNumber('payout');
                Route::post('payouts/{payout}/cancel', [AdminPayoutController::class, 'cancel'])->whereNumber('payout');

                Route::post('refunds/{refund}/approve', [AdminRefundController::class, 'approve'])->whereNumber('refund');
                Route::post('refunds/{refund}/reject', [AdminRefundController::class, 'reject'])->whereNumber('refund');
                Route::post('refunds/{refund}/processing', [AdminRefundController::class, 'startProcessing'])->whereNumber('refund');
                Route::post('refunds/{refund}/complete', [AdminRefundController::class, 'complete'])->whereNumber('refund');
                Route::post('refunds/{refund}/fail', [AdminRefundController::class, 'fail'])->whereNumber('refund');
                Route::post('refunds/{refund}/cancel', [AdminRefundController::class, 'cancel'])->whereNumber('refund');

                Route::post('payments/{payment}/capture', [AdminPaymentController::class, 'capture'])->whereNumber('payment');
                Route::post('payments/{payment}/fail', [AdminPaymentController::class, 'fail'])->whereNumber('payment');
            });

            /* ---- Notifications (D05) ---- */
            Route::middleware('platform.staff:platform.notifications.view')->group(function (): void {
                Route::get('notifications', [AdminNotificationController::class, 'index']);
                Route::get('notifications/unread-count', [AdminNotificationController::class, 'unreadCount']);
                Route::post('notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
                Route::post('notifications/{notification}/read', [AdminNotificationController::class, 'markRead']);
            });

            /* ---- Support inbox ---- */
            Route::middleware('platform.staff:platform.support.view')->group(function (): void {
                Route::get('support/tickets', [AdminSupportController::class, 'index']);
                Route::get('support/tickets/{ticket}', [AdminSupportController::class, 'show'])->whereNumber('ticket');
            });

            Route::middleware('platform.staff:platform.support.manage')->group(function (): void {
                Route::post('support/tickets/{ticket}/reply', [AdminSupportController::class, 'reply'])->whereNumber('ticket');
                Route::patch('support/tickets/{ticket}/status', [AdminSupportController::class, 'status'])->whereNumber('ticket');
            });

            /* ---- Content (offers, destinations, FAQ, legal) ---- */
            Route::middleware('platform.staff:platform.content.view')->group(function (): void {
                Route::get('offers', [AdminContentController::class, 'offers']);
                Route::get('featured-destinations', [AdminContentController::class, 'destinations']);
                Route::get('faqs', [AdminContentController::class, 'faqs']);
                Route::get('legal', [AdminContentController::class, 'legal']);
            });

            Route::middleware('platform.staff:platform.content.manage')->group(function (): void {
                Route::post('offers', [AdminContentController::class, 'storeOffer']);
                Route::patch('offers/{offer}', [AdminContentController::class, 'updateOffer'])->whereNumber('offer');
                Route::delete('offers/{offer}', [AdminContentController::class, 'destroyOffer'])->whereNumber('offer');
                Route::post('featured-destinations', [AdminContentController::class, 'storeDestination']);
                Route::patch('featured-destinations/{destination}', [AdminContentController::class, 'updateDestination'])->whereNumber('destination');
                Route::delete('featured-destinations/{destination}', [AdminContentController::class, 'destroyDestination'])->whereNumber('destination');
                Route::post('faqs', [AdminContentController::class, 'storeFaq']);
                Route::patch('faqs/{faq}', [AdminContentController::class, 'updateFaq'])->whereNumber('faq');
                Route::delete('faqs/{faq}', [AdminContentController::class, 'destroyFaq'])->whereNumber('faq');
                Route::put('legal/{type}', [AdminContentController::class, 'updateLegal'])->where('type', 'terms|privacy');
            });

            /* ---- Review moderation ---- */
            Route::middleware('platform.staff:platform.reviews.view')->group(function (): void {
                Route::get('reviews', [AdminReviewController::class, 'index']);
            });

            Route::middleware('platform.staff:platform.reviews.manage')->group(function (): void {
                Route::post('reviews/{review}/publish', [AdminReviewController::class, 'publish'])->whereNumber('review');
                Route::post('reviews/{review}/reject', [AdminReviewController::class, 'reject'])->whereNumber('review');
                Route::delete('reviews/{review}', [AdminReviewController::class, 'destroy'])->whereNumber('review');
            });

            /* ---- Staff and access control ---- */
            Route::middleware('platform.staff:platform.customers.view')->group(function (): void {
                Route::get('users', [AdminUserController::class, 'index']);
                Route::get('users/{user}', [AdminUserController::class, 'show'])->whereNumber('user');
                Route::get('customers/{user}', [AdminCustomerController::class, 'show'])->whereNumber('user');
            });

            Route::middleware('platform.staff:platform.customers.update')->group(function (): void {
                Route::post('users', [AdminUserController::class, 'store']);
                Route::patch('users/{user}', [AdminUserController::class, 'update'])->whereNumber('user');
                Route::post('users/{user}/activate', [AdminUserController::class, 'activate'])->whereNumber('user');
            });

            /* ---- Partner legal documents ---- */
            Route::middleware('platform.staff:platform.partner_requests.view')->group(function (): void {
                Route::get('organizations/{organization}/documents', [AdminOrganizationDocumentController::class, 'index']);
                Route::get('organizations/{organization}/documents/{document}/download', [AdminOrganizationDocumentController::class, 'download']);
            });

            Route::middleware('platform.staff:platform.partner_requests.review')->group(function (): void {
                Route::post('organizations/{organization}/documents/{document}/verify', [AdminOrganizationDocumentController::class, 'verify']);
            });

            /* ---- Account deletion requests ---- */
            Route::middleware('platform.staff:platform.deletion_requests.view')->group(function (): void {
                Route::get('deletion-requests', [AdminDeletionRequestController::class, 'index']);
                Route::get('deletion-requests/{deletionRequest}', [AdminDeletionRequestController::class, 'show'])->whereNumber('deletionRequest');
            });

            Route::middleware('platform.staff:platform.deletion_requests.process')->group(function (): void {
                Route::post('deletion-requests/{deletionRequest}/process', [AdminDeletionRequestController::class, 'process'])->whereNumber('deletionRequest');
                Route::post('deletion-requests/{deletionRequest}/cancel', [AdminDeletionRequestController::class, 'cancel'])->whereNumber('deletionRequest');
            });

            Route::middleware('platform.staff:platform.customers.block')->group(function (): void {
                Route::post('users/{user}/suspend', [AdminUserController::class, 'suspend'])->whereNumber('user');
                Route::post('users/{user}/block', [AdminUserController::class, 'block'])->whereNumber('user');
            });

            Route::middleware('platform.staff:platform.roles.assign')->group(function (): void {
                Route::post('users/{user}/role', [AdminUserController::class, 'assignRole'])->whereNumber('user');
            });

            Route::middleware('platform.staff:platform.roles.view')->group(function (): void {
                Route::get('roles', [AdminRoleController::class, 'index']);
                Route::get('roles/{role}', [AdminRoleController::class, 'show'])->whereNumber('role');
                Route::get('permissions', [AdminPermissionController::class, 'index']);
            });

            Route::middleware('platform.staff:platform.roles.manage')->group(function (): void {
                Route::post('roles', [AdminRoleController::class, 'store']);
                Route::patch('roles/{role}', [AdminRoleController::class, 'update'])->whereNumber('role');
                Route::put('roles/{role}/permissions', [AdminRoleController::class, 'syncPermissions'])->whereNumber('role');
                Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->whereNumber('role');
            });

            /* ---- Visa desk ---- */
            Route::middleware('platform.staff:platform.visa_requests.view')->group(function (): void {
                Route::get('visa-applications', [AdminVisaApplicationController::class, 'index']);
                Route::get('visa-applications/{application}', [AdminVisaApplicationController::class, 'show'])->whereNumber('application');
            });

            Route::middleware('platform.staff:platform.visa_requests.assign')->group(function (): void {
                Route::post('visa-applications/{application}/assign', [AdminVisaApplicationController::class, 'assign'])->whereNumber('application');
            });

            Route::middleware('platform.staff:platform.visa_requests.review')->group(function (): void {
                Route::post('visa-applications/{application}/review', [AdminVisaApplicationController::class, 'startReview'])->whereNumber('application');
                Route::get('visa-applications/{application}/documents/{document}/download', [AdminVisaApplicationController::class, 'downloadDocument'])
                    ->whereNumber('application')->whereNumber('document');
                Route::post('visa-applications/{application}/processing', [AdminVisaApplicationController::class, 'startProcessing'])->whereNumber('application');
                Route::post('visa-applications/{application}/request-documents', [AdminVisaApplicationController::class, 'requestDocuments'])->whereNumber('application');
                Route::post('visa-applications/{application}/documents/{document}/review', [AdminVisaApplicationController::class, 'reviewDocument'])
                    ->whereNumber('application')->whereNumber('document');
            });

            Route::middleware('platform.staff:platform.visa_requests.decide')->group(function (): void {
                Route::post('visa-applications/{application}/approve', [AdminVisaApplicationController::class, 'approve'])->whereNumber('application');
                Route::post('visa-applications/{application}/reject', [AdminVisaApplicationController::class, 'reject'])->whereNumber('application');
            });

            /* ---- Visa catalogue ---- */
            Route::middleware('platform.staff:platform.visa_catalog.view')->group(function (): void {
                Route::get('visa-offerings', [AdminVisaOfferingController::class, 'index']);
                Route::get('visa-offerings/{offering}', [AdminVisaOfferingController::class, 'show'])->whereNumber('offering');
            });

            Route::middleware('platform.staff:platform.visa_catalog.manage')->group(function (): void {
                Route::post('visa-offerings', [AdminVisaOfferingController::class, 'store']);
                Route::patch('visa-offerings/{offering}', [AdminVisaOfferingController::class, 'update'])->whereNumber('offering');
                Route::post('visa-offerings/{offering}/deactivate', [AdminVisaOfferingController::class, 'deactivate'])->whereNumber('offering');
                Route::post('visa-offerings/{offering}/documents', [AdminVisaOfferingController::class, 'storeDocument'])
                    ->whereNumber('offering');
                Route::patch('visa-offerings/{offering}/documents/{document}', [AdminVisaOfferingController::class, 'updateDocument'])
                    ->whereNumber('offering')->whereNumber('document');
                Route::delete('visa-offerings/{offering}/documents/{document}', [AdminVisaOfferingController::class, 'destroyDocument'])
                    ->whereNumber('offering')->whereNumber('document');
            });

            /* ---- eSIM catalogue ---- */
            Route::middleware('platform.staff:platform.esim_catalog.view')->group(function (): void {
                Route::get('esim-packages', [AdminEsimPackageController::class, 'index']);
            });

            Route::middleware('platform.staff:platform.esim_catalog.manage')->group(function (): void {
                Route::post('esim-packages', [AdminEsimPackageController::class, 'store']);
                Route::patch('esim-packages/{package}', [AdminEsimPackageController::class, 'update'])->whereNumber('package');
                Route::post('esim-packages/{package}/deactivate', [AdminEsimPackageController::class, 'deactivate'])->whereNumber('package');
            });

            Route::middleware('platform.staff:platform.esim_catalog.sync')->group(function (): void {
                Route::post('esim-packages/sync', [AdminEsimPackageController::class, 'sync']);
            });

            /* ---- eSIM order fulfilment ---- */
            Route::middleware('platform.staff:platform.esim_catalog.view')->group(function (): void {
                Route::get('esim-orders', [AdminEsimOrderController::class, 'index']);
                Route::get('esim-orders/{order}', [AdminEsimOrderController::class, 'show'])->whereNumber('order');
            });

            Route::middleware('platform.staff:platform.esim_catalog.manage')->group(function (): void {
                Route::post('esim-orders/{order}/issue', [AdminEsimOrderController::class, 'issue'])->whereNumber('order');
            });
        });
    });
});
