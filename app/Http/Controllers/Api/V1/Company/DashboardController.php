<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'stats' => $this->dashboard->stats($user),
                'bookings_chart' => $this->dashboard->bookingsChart($user),
                'today_tasks' => $this->dashboard->todayTasks($user),
                'upcoming_trips' => $this->dashboard->upcomingTrips($user),
                'team_activity' => $this->dashboard->teamActivity($user),
            ],
        ]);
    }
}
