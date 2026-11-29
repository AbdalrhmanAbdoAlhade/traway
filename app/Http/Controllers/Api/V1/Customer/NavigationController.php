<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\TenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * App bootstrap/navigation: which areas this user can open, the permissions of
 * the active tenant and which external providers are actually connected.
 * Feature flags reflect configuration; they never pretend an integration exists.
 */
class NavigationController extends Controller
{
    public function show(
        Request $request,
        TenantResolver $tenants,
        AuthorizationService $authz,
    ): JsonResponse {
        $user = $request->user();
        $membership = $tenants->membershipFor($user);
        $organization = $membership?->organization;
        $permissions = [];

        if ($membership !== null && $organization !== null) {
            $authz->useTeam((int) $organization->getKey());
            $permissions = $authz->effectivePermissions($membership);
        }

        $isPartner = $organization !== null
            && in_array($organization->type, [Organization::TYPE_COMPANY, Organization::TYPE_HOTEL], true);

        $platformSections = [];

        if ($user->isPlatformStaff()) {
            $platformSections = collect([
                'overview' => 'platform.overview.view',
                'bookings' => 'platform.bookings.view',
                'finance' => 'platform.finance.view',
                'reviews' => 'platform.reviews.view',
                'customers' => 'platform.customers.view',
                'roles' => 'platform.roles.view',
                'visa' => 'platform.visa_requests.view',
                'esim' => 'platform.esim_catalog.view',
            ])->filter(fn (string $permission) => in_array($permission, $permissions, true))
                ->keys()
                ->values()
                ->all();
        }

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'locale' => $user->locale,
                    'unverified_email' => ! $user->hasVerifiedEmail(),
                    'unverified_phone' => ! $user->hasVerifiedPhone(),
                    'anonymized' => $user->isAnonymized(),
                ],
                'active_organization' => $organization === null ? null : [
                    'id' => $organization->getKey(),
                    'name' => $organization->name,
                    'type' => $organization->type,
                    'is_owner' => (bool) $membership?->is_owner,
                ],
                'permissions' => $permissions,
                'sections' => [
                    'customer' => [
                        'bookings', 'checkout', 'travelers', 'documents', 'visa',
                        'esim', 'favorites', 'reviews', 'notifications', 'profile',
                    ],
                    'partner' => $isPartner
                        ? ['dashboard', 'tours', 'hotels', 'bookings', 'team', 'settings', 'finance']
                        : [],
                    'platform' => $platformSections,
                ],
                'features' => [
                    'payments' => [
                        'driver' => (string) config('services.payments.driver', 'null'),
                        'available' => ! in_array((string) config('services.payments.driver', 'null'), ['null', ''], true),
                    ],
                    'flights' => [
                        'driver' => (string) config('services.flights.driver', 'null'),
                        'available' => ! in_array((string) config('services.flights.driver', 'null'), ['null', ''], true),
                    ],
                    'esim' => [
                        'driver' => (string) config('services.esim.driver', 'null'),
                        'available' => ! in_array((string) config('services.esim.driver', 'null'), ['null', ''], true),
                    ],
                ],
                'locales' => ['ar', 'en'],
            ],
        ]);
    }
}
