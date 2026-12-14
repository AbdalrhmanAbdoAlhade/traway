<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerTourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerNextTripController extends Controller
{
    public function __construct(private readonly CustomerTourService $service)
    {
    }

    /** أقرب رحلة قادمة للعميل (للشاشة الرئيسية) */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->service->nextTrip($request->user('customer')),
        ]);
    }
}