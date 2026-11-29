<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisaOfferingResource;
use App\Models\VisaOffering;
use App\Models\VisaOfferingDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VisaOfferingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'country_code' => ['sometimes', 'string', 'size:2'],
            'visa_type' => ['sometimes', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = VisaOffering::query()->with('documents')->latest('id');

        if (! empty($validated['country_code'])) {
            $query->where('country_code', strtoupper($validated['country_code']));
        }

        if (! empty($validated['visa_type'])) {
            $query->where('visa_type', $validated['visa_type']);
        }

        if (array_key_exists('is_active', $validated)) {
            $query->where('is_active', (bool) $validated['is_active']);
        }

        return VisaOfferingResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(VisaOffering $offering): VisaOfferingResource
    {
        return new VisaOfferingResource($offering->load('documents'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request, true);

        $offering = VisaOffering::create([
            ...$validated,
            'organization_id' => null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'created_by' => $request->user()->getKey(),
        ]);

        return (new VisaOfferingResource($offering->load('documents')))->response()->setStatusCode(201);
    }

    public function update(Request $request, VisaOffering $offering): VisaOfferingResource
    {
        $validated = $this->validatePayload($request, false);

        $offering->fill($validated)->save();

        return new VisaOfferingResource($offering->refresh()->load('documents'));
    }

    public function storeDocument(Request $request, VisaOffering $offering): JsonResponse
    {
        $validated = $this->validateDocumentPayload($request, true);

        $document = $offering->documents()->create($validated);

        return response()->json(['data' => $document], 201);
    }

    public function updateDocument(
        Request $request,
        VisaOffering $offering,
        VisaOfferingDocument $document,
    ): JsonResponse {
        $this->documentIn($offering, $document);

        $validated = $this->validateDocumentPayload($request, false);

        $document->fill($validated)->save();

        return response()->json(['data' => $document->refresh()]);
    }

    public function destroyDocument(
        Request $request,
        VisaOffering $offering,
        VisaOfferingDocument $document,
    ): JsonResponse {
        $this->documentIn($offering, $document);

        $document->delete();

        return response()->json(null, 204);
    }

    public function deactivate(Request $request, VisaOffering $offering): VisaOfferingResource
    {
        $offering->forceFill(['is_active' => false])->save();

        return new VisaOfferingResource($offering->refresh());
    }

    private function documentIn(VisaOffering $offering, VisaOfferingDocument $document): void
    {
        abort_unless((int) $document->visa_offering_id === (int) $offering->getKey(), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDocumentPayload(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        $validated = $request->validate([
            'document_type' => [$required, 'string', 'max:40'],
            'name' => [$required, 'array:ar,en', 'min:1'],
            'name.ar' => ['nullable', 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],
            'is_mandatory' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
        ]);

        if (isset($validated['name'])) {
            $hasTranslation = collect($validated['name'])->contains(
                fn ($value) => is_string($value) && trim($value) !== ''
            );

            if (! $hasTranslation) {
                abort(422, 'The name must contain at least one non-empty translation.');
            }
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'country_code' => [$required, 'string', 'size:2'],
            'visa_type' => [$required, 'string', 'max:50'],
            'name' => [$required, 'array:ar,en'],
            'name.ar' => ['nullable', 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'array:ar,en'],
            'description.ar' => ['nullable', 'string'],
            'description.en' => ['nullable', 'string'],
            'price_cents' => [$required, 'integer', 'min:0'],
            'expected_days_min' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'expected_days_max' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365', 'gte:expected_days_min'],
            'offered_from' => ['sometimes', 'nullable', 'date'],
            'offered_until' => ['sometimes', 'nullable', 'date', 'after_or_equal:offered_from'],
            'issued_validity_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:3650'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
