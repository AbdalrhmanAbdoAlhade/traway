<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Organization;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\TenantResolver;
use Illuminate\Http\Request;

abstract class CompanyPortalController extends Controller
{
    protected function membership(Request $request): Membership
    {
        $membership = app(TenantResolver::class)->membershipFor($request->user());

        abort_if($membership === null, 403, 'No active organization is bound to this token.');

        app(AuthorizationService::class)->useTeam((int) $membership->organization_id);

        return $membership;
    }

    protected function organization(Request $request): Organization
    {
        $organization = $this->membership($request)->organization;

        abort_if($organization === null, 403, 'The organization is not available.');

        return $organization;
    }
}
