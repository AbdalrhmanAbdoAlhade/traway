<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ProviderUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Resources\EsimPackageResource;
use App\Models\EsimPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EsimPackageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'country_code' => ['sometimes', 'string', 'size:2'],
            'is_active' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = EsimPackage::query()->latest('id');

        if (! empty($validated['country_code'])) {
            $query->where('country_code', strtoupper($validated['country_code']));
        }

        if (array_key_exists('is_active', $validated)) {
            $query->where('is_active', (bool) $validated['is_active']);
        }

        return EsimPackageResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request, true);

        $package = EsimPackage::create([
            ...$validated,
            'country_code' => strtoupper($validated['country_code']),
            'provider' => $validated['provider'] ?? 'manual',
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'synced_at' => now(),
        ]);

        return (new EsimPackageResource($package))->response()->setStatusCode(201);
    }

    public function update(Request $request, EsimPackage $package): EsimPackageResource
    {
        $validated = $this->validatePayload($request, false);

        if (isset($validated['country_code'])) {
            $validated['country_code'] = strtoupper($validated['country_code']);
        }

        $package->fill($validated)->save();

        return new EsimPackageResource($package->refresh());
    }

    public function deactivate(Request $request, EsimPackage $package): EsimPackageResource
    {
        $package->forceFill(['is_active' => false])->save();

        return new EsimPackageResource($package->refresh());
    }

    /**
     * Provider sync is not connected; never fabricate a catalogue.
     */
    public function sync(): JsonResponse
    {
        throw new ProviderUnavailableException(
            'eSIM provider synchronisation is unavailable until a provider is connected.',
            'esim',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'provider' => ['sometimes', 'string', 'max:50'],
            'provider_package_id' => [$required, 'string', 'max:100'],
            'country_code' => [$required, 'string', 'size:2'],
            'name' => [$required, 'string', 'max:255'],
            'data_mb' => [$required, 'integer', 'min:1'],
            'validity_days' => [$required, 'integer', 'min:1', 'max:365'],
            'cost_cents' => [$required, 'integer', 'min:0'],
            'markup_bp' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000'],
            'sale_price_cents' => [$required, 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
