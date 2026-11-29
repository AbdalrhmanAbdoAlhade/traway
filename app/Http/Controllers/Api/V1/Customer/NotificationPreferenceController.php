<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationPreferenceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $preference = NotificationPreference::query()->firstOrCreate(
            ['user_id' => $request->user()->getKey()],
            ['preferences' => NotificationPreference::defaults()],
        );

        return response()->json(['data' => [
            'preferences' => array_replace_recursive(
                NotificationPreference::defaults(),
                $preference->preferences ?? [],
            ),
            'categories' => NotificationPreference::CATEGORIES,
            'channels' => NotificationPreference::CHANNELS,
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['array'],
            'preferences.*.*' => ['boolean'],
        ]);

        $allowed = NotificationPreference::defaults();
        $incoming = $validated['preferences'];

        foreach (array_keys($incoming) as $category) {
            if (! array_key_exists($category, $allowed)) {
                abort(422, 'Unknown notification category.');
            }
        }

        $merged = $allowed;

        foreach ($incoming as $category => $channels) {
            foreach ($channels as $channel => $enabled) {
                if (! array_key_exists($channel, $allowed[$category])) {
                    abort(422, 'Unknown notification channel.');
                }

                $merged[$category][$channel] = (bool) $enabled;
            }
        }

        $preference = NotificationPreference::query()->updateOrCreate(
            ['user_id' => $request->user()->getKey()],
            ['preferences' => $merged],
        );

        return response()->json(['data' => ['preferences' => $preference->preferences]]);
    }
}
