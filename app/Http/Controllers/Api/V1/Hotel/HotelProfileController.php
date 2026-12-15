<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hotel\UpdateHotelProfileRequest;
use App\Http\Resources\HotelProfileResource;
use App\Services\HotelProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class HotelProfileController extends Controller
{
    public function __construct(private readonly HotelProfileService $profileService)
    {
    }

   public function show(Request $request): HotelProfileResource
{
    return new HotelProfileResource(
        $this->profileService->for($request->user())->load('images')
    );
}

    public function update(UpdateHotelProfileRequest $request): JsonResponse
    {
        $profile = $this->profileService->update($request->user(), $request->validated());

        return response()->json(['message' => __('messages.hotel_profile_updated'), 'data' => new HotelProfileResource($profile->load('images'))]);
    }

    public function publish(Request $request): JsonResponse
    {
        return response()->json(['message' => __('messages.hotel_published'), 'data' => new HotelProfileResource($this->profileService->publish($request->user()))]);
    }
}
