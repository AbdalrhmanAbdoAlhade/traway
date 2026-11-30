<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminBookingController extends Controller
{
    public function __construct(private readonly AdminBookingService $bookingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $result = $this->bookingService->all($request->only(['type', 'q']));

        return response()->json([
            'counts' => $result['counts'],
            'data' => $result['rows'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->bookingService->all($request->only(['type', 'q']))['rows'];

        return response()->streamDownload(
            fn () => print ($this->bookingService->toCsv($rows)),
            'traway-bookings-' . now()->format('Y-m-d') . '.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
