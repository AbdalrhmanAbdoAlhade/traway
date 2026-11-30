<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hotel\StoreRoomTypeRequest;
use App\Http\Resources\RoomTypeResource;
use App\Models\RoomType;
use App\Services\RoomTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomTypeController extends Controller
{
    public function __construct(private readonly RoomTypeService $roomTypeService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return RoomTypeResource::collection(
            $this->roomTypeService->list($request->user(), $request->only(['q', 'published', 'per_page']))
        )->response();
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'bed_type' => ['nullable', 'string', 'max:100'],
            'area_sqm' => ['nullable', 'integer', 'min:5', 'max:2000'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:10'],
            'max_children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'total_rooms' => ['required', 'integer', 'min:1', 'max:500'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'breakfast_included' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $roomType = $this->roomTypeService->create($request->user(), $data, $request->file('image'));

        return response()->json(['message' => __('messages.room_type_created'), 'data' => new RoomTypeResource($roomType)], 201);
    }

    public function show(Request $request, RoomType $roomType): JsonResponse
    {
        abort_unless($roomType->partner_id === $request->user()->partner_id, 404);

        return new RoomTypeResource($roomType->load('rooms'));
    }

    public function update(Request $request, RoomType $roomType): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'bed_type' => ['nullable', 'string', 'max:100'],
            'area_sqm' => ['nullable', 'integer', 'min:5', 'max:2000'],
            'max_adults' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'max_children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'total_rooms' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'base_price' => ['sometimes', 'numeric', 'min:1'],
            'breakfast_included' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        return response()->json([
            'message' => __('messages.room_type_updated'),
            'data' => new RoomTypeResource($this->roomTypeService->update($request->user(), $roomType, $data, $request->file('image'))),
        ]);
    }

    public function publish(Request $request, RoomType $roomType): JsonResponse
    {
        $roomType = $this->roomTypeService->togglePublish($request->user(), $roomType);

        return response()->json(['message' => __('messages.room_type_publish_toggled'), 'data' => new RoomTypeResource($roomType)]);
    }

    public function destroy(Request $request, RoomType $roomType): JsonResponse
    {
        $this->roomTypeService->delete($request->user(), $roomType);

        return response()->json(['message' => __('messages.room_type_deleted')]);
    }
}
