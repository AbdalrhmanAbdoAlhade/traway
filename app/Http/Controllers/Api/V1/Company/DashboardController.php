<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Models\Tour;
use App\Services\Company\CompanyDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends CompanyPortalController
{
    public function __construct(private readonly CompanyDashboardService $dashboard) {}

    public function show(Request $request): JsonResponse
    {
        $organization = $this->organization($request);

        $this->authorize('viewAny', Tour::class);

        return response()->json([
            'data' => $this->dashboard->overview($organization),
        ]);
    }
}
