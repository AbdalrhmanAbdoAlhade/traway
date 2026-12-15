<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hotel\BulkRateRequest;
use App\Models\RoomType;
use App\Services\RoomRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class RoomRateController extends Controller
{
    public function __construct(private readonly RoomRateService $rateService)
    {
    }

    public function calendar(Request $request, RoomType $roomType): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'days' => ['sometimes', 'integer', 'min:1', 'max:60'],
        ]);

        $from = Carbon::createFromFormat(
            '!Y-m-d',
            $validated['from'] ?? now()->toDateString()
        );

        $days = (int) ($validated['days'] ?? 21);

        return response()->json([
            'data' => [
                'room_type' => $roomType->only([
                    'id',
                    'name',
                    'base_price',
                    'total_rooms',
                ]),
                'days' => $this->rateService->calendar(
                    $request->user(),
                    $roomType,
                    $from,
                    $days
                ),
            ],
        ]);
    }

    public function bulk(BulkRateRequest $request, RoomType $roomType): JsonResponse
    {
        return response()->json([
            'message' => __('messages.rates_updated'),
            'data' => $this->rateService->bulkApply(
                $request->user(),
                $roomType,
                $request->validated()
            ),
        ]);
    }
}
