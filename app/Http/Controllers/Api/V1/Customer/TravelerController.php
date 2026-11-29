<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\TravelerResource;
use App\Models\Traveler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TravelerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'type' => ['sometimes', Rule::in(['adult', 'child', 'infant'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $request->user()->travelers()->latest('id');

        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        return TravelerResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        $traveler = $request->user()->travelers()->create($this->validated($request));

        return (new TravelerResource($traveler))->response()->setStatusCode(201);
    }

    public function show(Request $request, Traveler $traveler): TravelerResource
    {
        $this->authorizeOwner($request, $traveler);

        return new TravelerResource($traveler);
    }

    public function update(Request $request, Traveler $traveler): TravelerResource
    {
        $this->authorizeOwner($request, $traveler);

        $traveler->update($this->validated($request, partial: true));

        return new TravelerResource($traveler->refresh());
    }

    public function destroy(Request $request, Traveler $traveler): JsonResponse
    {
        $this->authorizeOwner($request, $traveler);

        $traveler->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'type' => [$required, Rule::in(['adult', 'child', 'infant'])],
            'first_name' => [$required, 'string', 'max:100'],
            'last_name' => [$required, 'string', 'max:100'],
            'gender' => ['sometimes', 'nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'nationality' => ['sometimes', 'nullable', 'string', 'max:100'],
            'passport_number' => ['sometimes', 'nullable', 'string', 'max:30'],
            'passport_issuing_country' => ['sometimes', 'nullable', 'string', 'size:2'],
            'passport_expires_at' => ['sometimes', 'nullable', 'date', 'after:today'],
        ]);
    }

    private function authorizeOwner(Request $request, Traveler $traveler): void
    {
        abort_unless((int) $traveler->user_id === (int) $request->user()->getKey(), 404);
    }
}
