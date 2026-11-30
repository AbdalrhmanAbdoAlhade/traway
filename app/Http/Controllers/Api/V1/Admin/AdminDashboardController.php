<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboardService;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboard)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'stats' => $this->dashboard->stats(),
                'monthly_sales' => $this->dashboard->monthlySales(),
                'service_distribution' => $this->dashboard->serviceDistribution(),
                'commission_this_month' => $this->dashboard->commissionThisMonth(),
                'pending_approvals' => $this->dashboard->pendingApprovals(),
                'latest_bookings' => $this->dashboard->latestBookings(),
            ],
        ]);
    }
}
