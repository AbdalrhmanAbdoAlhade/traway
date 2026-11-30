<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Http\Controllers\Controller;
use App\Services\HotelDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelDashboardController extends Controller
{
    public function __construct(private readonly HotelDashboardService $dashboard)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'stats' => $this->dashboard->stats($user),
                'expected_occupancy' => $this->dashboard->expectedOccupancy($user),
                'available_tonight' => $this->dashboard->availableTonight($user),
                'arrivals' => $this->dashboard->arrivals($user),
            ],
        ]);
    }
}
