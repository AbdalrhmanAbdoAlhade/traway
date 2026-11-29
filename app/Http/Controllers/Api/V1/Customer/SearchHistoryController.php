<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\SavedSearch;
use App\Models\SearchEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchHistoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $saved = SavedSearch::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('last_used_at')
            ->latest('id')
            ->limit(20)
            ->get();

        $recent = SearchEvent::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('created_at')
            ->limit(20)
            ->get();

        return response()->json(['data' => [
            'saved' => $saved,
            'recent' => $recent,
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:destinations,hotels,tours,visa,esim'],
            'query' => ['required', 'string', 'min:1', 'max:150'],
            'filters' => ['sometimes', 'nullable', 'array'],
        ]);

        $saved = SavedSearch::query()->updateOrCreate(
            [
                'user_id' => $request->user()->getKey(),
                'type' => $validated['type'],
                'query' => $validated['query'],
            ],
            [
                'filters' => $validated['filters'] ?? null,
                'last_used_at' => now(),
            ],
        );

        SearchEvent::create([
            'user_id' => $request->user()->getKey(),
            'query' => $validated['query'],
            'type' => $validated['type'],
            'created_at' => now(),
        ]);

        return response()->json(['data' => $saved], 201);
    }

    public function destroy(Request $request, SavedSearch $savedSearch): JsonResponse
    {
        abort_unless((int) $savedSearch->user_id === (int) $request->user()->getKey(), 404);

        $savedSearch->delete();

        return response()->json(null, 204);
    }

    public function clear(Request $request): JsonResponse
    {
        SavedSearch::query()->where('user_id', $request->user()->getKey())->delete();

        return response()->json(['message' => 'Search history cleared.']);
    }

    public function popular(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:destinations,hotels,tours,visa,esim'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        $query = SearchEvent::query()
            ->where('created_at', '>=', now()->subDays(30));

        if (! empty($validated['type'])) {
            $query->where('type', 'like', $validated['type'].'%');
        }

        $popular = $query
            ->selectRaw('query, COUNT(*) as searches')
            ->groupBy('query')
            ->orderByDesc('searches')
            ->limit($validated['limit'] ?? 10)
            ->get();

        return response()->json(['data' => $popular]);
    }
}
