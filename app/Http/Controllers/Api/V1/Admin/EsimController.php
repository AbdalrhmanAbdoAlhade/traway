<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEsimPackageRequest;
use App\Http\Resources\Admin\EsimPackageResource;
use App\Models\EsimPackage;
use App\Services\Admin\EsimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EsimController extends Controller
{
    public function __construct(private readonly EsimService $esimService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->esimService->overview($request->input('country'))]);
    }

    public function sync(): JsonResponse
    {
        return response()->json(['message' => __('messages.packages_synced'), 'data' => $this->esimService->syncPackages()]);
    }

    public function margin(Request $request): JsonResponse
    {
        $data = $request->validate(['margin_percent' => ['required', 'numeric', 'min:0', 'max:500']]);

        return response()->json(['message' => __('messages.margin_updated'), 'data' => ['margin_percent' => (float) $this->esimService->updateMargin($data['margin_percent'])->margin_percent]]);
    }

    public function store(StoreEsimPackageRequest $request): JsonResponse
    {
        return response()->json(['message' => __('messages.package_saved'), 'data' => new EsimPackageResource($this->esimService->upsertPackage($request->validated()))], 201);
    }

    public function togglePublish(EsimPackage $package): JsonResponse
    {
        return response()->json(['message' => __('messages.publish_toggled'), 'data' => new EsimPackageResource($this->esimService->togglePublish($package))]);
    }

    public function sell(Request $request): JsonResponse
    {
        $data = $request->validate(['package_id' => ['required', 'exists:esim_packages,id'], 'client_name' => ['required', 'string', 'max:150']]);

        return response()->json(['message' => __('messages.esim_sold'), 'data' => $this->esimService->sellOrder($data)], 201);
    }
}
