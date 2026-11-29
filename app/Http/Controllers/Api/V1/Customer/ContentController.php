<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FeaturedDestination;
use App\Models\LegalPage;
use App\Models\Offer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function offers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'in:flight,hotel,tour,esim'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Offer::query()->visible();

        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        return response()->json($query->paginate($validated['per_page'] ?? 20));
    }

    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'region' => ['sometimes', 'in:gulf,europe,asia,islands'],
            'destination_of_month' => ['sometimes', 'boolean'],
            'has_visa' => ['sometimes', 'boolean'],
            'has_esim' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = FeaturedDestination::query()->visible();

        foreach (['region', 'destination_of_month', 'has_visa', 'has_esim'] as $filter) {
            if (array_key_exists($filter, $validated)) {
                $query->where($filter, $validated[$filter]);
            }
        }

        return response()->json($query->paginate($validated['per_page'] ?? 20));
    }

    public function faqs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'string', 'max:40'],
            'q' => ['sometimes', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Faq::query()->visible();

        if (! empty($validated['category'])) {
            $query->where('category', $validated['category']);
        }

        if (! empty($validated['q'])) {
            $term = '%'.$validated['q'].'%';
            $query->where(fn ($q) => $q->where('question->en', 'like', $term)
                ->orWhere('question->ar', 'like', $term)
                ->orWhere('answer->en', 'like', $term)
                ->orWhere('answer->ar', 'like', $term));
        }

        return response()->json($query->paginate($validated['per_page'] ?? 50));
    }

    public function legal(string $type): JsonResponse
    {
        abort_unless(in_array($type, [LegalPage::SLUG_TERMS, LegalPage::SLUG_PRIVACY], true), 404);

        $page = LegalPage::query()->where('slug', $type)->firstOrFail();

        return response()->json(['data' => [
            'type' => $page->slug,
            'title' => $page->title,
            'sections' => $page->sections,
            'version' => $page->version,
            'effective_at' => $page->effective_at?->toISOString(),
            'updated_at' => $page->updated_at?->toISOString(),
        ]]);
    }
}
