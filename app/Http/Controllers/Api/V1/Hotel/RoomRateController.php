<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hotel\BulkRateRequest;
use App\Models\RoomType;
use App\Services\RoomRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomRateController extends Controller
{
    public function __construct(private readonly RoomRateService $rateService)
    {
    }

    public function calendar(Request $request, RoomType $roomType): JsonResponse
    {
        $from = $request->date('from', now()->toDateString());
        $days = min((int) $request->input('days', 21), 60);

        return response()->json([
            'data' => [
                'room_type' => $roomType->only(['id', 'name', 'base_price', 'total_rooms']),
                'days' => $this->rateService->calendar($request->user(), $roomType, $from, $days),
            ],
        ]);
    }

    public function bulk(BulkRateRequest $request, RoomType $roomType): JsonResponse
    {
        return response()->json([
            'message' => __('messages.rates_updated'),
            'data' => $this->rateService->bulkApply($request->user(), $roomType, $request->validated()),
        ]);
    }
}
