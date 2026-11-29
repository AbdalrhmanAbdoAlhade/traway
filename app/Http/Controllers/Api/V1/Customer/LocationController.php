<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'type' => ['sometimes', 'in:city,airport'],
            'popular' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Location::query();

        if (! empty($validated['q'])) {
            $term = '%'.$validated['q'].'%';
            $query->where(fn ($q) => $q->where('city', 'like', $term)
                ->orWhere('country', 'like', $term)
                ->orWhere('airport', 'like', $term)
                ->orWhere('iata', 'like', strtoupper($term)));
        }

        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (($validated['popular'] ?? false) === true) {
            $query->where('is_popular', true);
        }

        $query->orderByDesc('is_popular')->orderByDesc('search_count')->orderBy('city');

        return response()->json($query->paginate($validated['per_page'] ?? 30));
    }
}
