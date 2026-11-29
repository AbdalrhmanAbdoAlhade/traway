<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Device registration for future push delivery. Only the token is stored; the
 * push provider is not connected yet, so no message is fabricated here.
 */
class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $devices = $request->user()->devices()
            ->whereNull('revoked_at')
            ->latest('id')
            ->get()
            ->map(fn (UserDevice $device) => $this->present($device));

        return response()->json(['data' => $devices]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'device_type' => ['required', Rule::in(['ios', 'android', 'web'])],
        ]);

        $device = $request->user()->devices()->updateOrCreate(
            ['device_token' => $validated['device_token']],
            [
                'device_name' => $validated['device_name'] ?? ucfirst($validated['device_type']).' device',
                'device_type' => $validated['device_type'],
                'last_used_at' => now(),
                'revoked_at' => null,
            ],
        );

        return response()->json(['data' => $this->present($device)], 201);
    }

    public function destroy(Request $request, UserDevice $device): JsonResponse
    {
        abort_unless((int) $device->user_id === (int) $request->user()->getKey(), 404);

        $device->revoke();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(UserDevice $device): array
    {
        return [
            'id' => $device->id,
            'device_name' => $device->device_name,
            'device_type' => $device->device_type,
            'last_used_at' => $device->last_used_at?->toISOString(),
        ];
    }
}
