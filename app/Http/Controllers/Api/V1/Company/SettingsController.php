<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\TenantResolver;
use App\Services\Organization\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function __construct(
        private readonly TenantResolver $tenants,
        private readonly AuthorizationService $authz,
        private readonly OrganizationService $organizations,
    ) {}

    private function organization(Request $request): Organization
    {
        $organizationId = $this->tenants->organizationIdFor($request->user());

        abort_if(
            $organizationId === null,
            403,
            'No active organization is bound to this token.'
        );

        $this->authz->useTeam($organizationId);

        return Organization::query()->findOrFail($organizationId);
    }

    private function profileData(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'type' => $organization->type,
            'name' => $organization->name,
            'legal_name' => $organization->legal_name,
            'slug' => $organization->slug,
            'country_code' => $organization->country_code,
            'city' => $organization->city,
            'phone' => $organization->phone,
            'email' => $organization->email,
        ];
    }

    public function show(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        abort_unless(
            $this->authz->allows(
                $request->user(),
                'org.profile.view',
                $organization
            ),
            403,
            'This action is unauthorized.'
        );

        return response()->json([
            'data' => $this->profileData($organization),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'country_code' => [
                'sometimes',
                'nullable',
                'string',
                'size:2',
                'uppercase',
                Rule::exists('countries', 'code')
                    ->where(fn ($query) => $query->where('is_active', true)),
            ],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
        ]);

        $updated = $this->organizations->update(
            $request->user(),
            $organization,
            $validated
        );

        return response()->json([
            'data' => $this->profileData($updated),
        ]);
    }
}
