<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\UpdateCompanyBankRequest;
use App\Http\Requests\Company\UpdateCompanyProfileRequest;
use App\Http\Resources\CompanyProfileResource;
use App\Services\CompanyProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyProfileController extends Controller
{
    public function __construct(private readonly CompanyProfileService $profileService)
    {
    }

    public function show(Request $request): JsonResponse
    {
        return (new CompanyProfileResource(
            $this->profileService->for($request->user())->load('documents', 'partner')
        ))->response();
    }

    public function update(UpdateCompanyProfileRequest $request): JsonResponse
    {
        $profile = $this->profileService->update($request->user(), $request->validated(), $request->file('logo'));

        return response()->json(['message' => __('messages.company_updated'), 'data' => new CompanyProfileResource($profile->load('partner'))]);
    }

    public function updateBank(UpdateCompanyBankRequest $request): JsonResponse
    {
        $profile = $this->profileService->updateBank($request->user(), $request->validated());

        return response()->json(['message' => __('messages.bank_updated'), 'data' => new CompanyProfileResource($profile)]);
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'in:tourism_license,commercial_register,tax_card'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $profile = $this->profileService->addDocument($request->user(), $request->input('type'), $request->file('file'));

        return response()->json(['message' => __('messages.document_uploaded'), 'data' => new CompanyProfileResource($profile->load('documents'))]);
    }
}
