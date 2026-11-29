<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\FeaturedDestination;
use App\Models\Hotel;
use App\Models\Tour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    private const TYPES = [
        'tour' => Tour::class,
        'hotel' => Hotel::class,
        'destination' => FeaturedDestination::class,
    ];

    public function index(Request $request): JsonResponse
    {
        $favorites = $request->user()->favorites()->with('favoritable')->latest('id')->get();

        return response()->json([
            'data' => $favorites->map(fn (Favorite $favorite) => [
                'id' => $favorite->id,
                'type' => array_search($favorite->favoritable_type, self::TYPES, true) ?: $favorite->favoritable_type,
                'item' => $favorite->favoritable,
                'created_at' => $favorite->created_at?->toISOString(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:tour,hotel,destination'],
            'id' => ['required', 'integer', 'min:1'],
        ]);

        $class = self::TYPES[$validated['type']];
        $class::query()->findOrFail((int) $validated['id']);

        $favorite = Favorite::query()->firstOrCreate([
            'user_id' => $request->user()->getKey(),
            'favoritable_type' => $validated['type'],
            'favoritable_id' => (int) $validated['id'],
        ]);

        return response()->json(['data' => ['id' => $favorite->id]], 201);
    }

    public function destroy(Request $request, Favorite $favorite): JsonResponse
    {
        abort_unless((int) $favorite->user_id === (int) $request->user()->getKey(), 404);

        $favorite->delete();

        return response()->json(['message' => 'Removed from favorites.']);
    }
}
