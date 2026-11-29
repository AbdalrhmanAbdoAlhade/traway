<?php

namespace App\Http\Controllers\Api\V1\Admin;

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
        $query = Offer::query()->latest('sort_order')->latest('id');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return response()->json($query->paginate(min(max((int) $request->integer('per_page', 20), 1), 100)));
    }

    public function storeOffer(Request $request): JsonResponse
    {
        $data = $this->offerData($request);

        $offer = Offer::create($data + ['created_by' => $request->user()->getKey()]);

        return response()->json(['data' => $offer], 201);
    }

    public function updateOffer(Request $request, Offer $offer): JsonResponse
    {
        $offer->update($this->offerData($request, $offer));

        return response()->json(['data' => $offer->refresh()]);
    }

    public function destroyOffer(Offer $offer): JsonResponse
    {
        $offer->delete();

        return response()->json(null, 204);
    }

    public function destinations(Request $request): JsonResponse
    {
        $query = FeaturedDestination::query()->latest('sort_order')->latest('id');

        if ($request->filled('region')) {
            $query->where('region', $request->string('region')->toString());
        }

        return response()->json($query->paginate(min(max((int) $request->integer('per_page', 20), 1), 100)));
    }

    public function storeDestination(Request $request): JsonResponse
    {
        $destination = FeaturedDestination::create($this->destinationData($request));

        return response()->json(['data' => $destination], 201);
    }

    public function updateDestination(Request $request, FeaturedDestination $destination): JsonResponse
    {
        $destination->update($this->destinationData($request, $destination));

        return response()->json(['data' => $destination->refresh()]);
    }

    public function destroyDestination(FeaturedDestination $destination): JsonResponse
    {
        $destination->delete();

        return response()->json(null, 204);
    }

    public function faqs(Request $request): JsonResponse
    {
        $query = Faq::query()->orderBy('sort_order')->orderBy('id');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return response()->json($query->paginate(min(max((int) $request->integer('per_page', 50), 1), 100)));
    }

    public function storeFaq(Request $request): JsonResponse
    {
        $faq = Faq::create($this->faqData($request));

        return response()->json(['data' => $faq], 201);
    }

    public function updateFaq(Request $request, Faq $faq): JsonResponse
    {
        $faq->update($this->faqData($request, $faq));

        return response()->json(['data' => $faq->refresh()]);
    }

    public function destroyFaq(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(null, 204);
    }

    public function legal(Request $request): JsonResponse
    {
        return response()->json(['data' => LegalPage::query()->orderBy('slug')->get()]);
    }

    public function updateLegal(Request $request, string $type): JsonResponse
    {
        abort_unless(in_array($type, [LegalPage::SLUG_TERMS, LegalPage::SLUG_PRIVACY], true), 404);

        $validated = $request->validate([
            'title' => ['required'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.n' => ['required', 'integer', 'min:1'],
            'sections.*.heading' => ['required'],
            'sections.*.paragraph' => ['required'],
            'version' => ['sometimes', 'string', 'max:20'],
            'effective_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $page = LegalPage::query()->updateOrCreate(
            ['slug' => $type],
            [
                'title' => $this->translation($validated['title']),
                'sections' => $validated['sections'],
                'version' => $validated['version'] ?? '1.0',
                'effective_at' => $validated['effective_at'] ?? now(),
                'updated_by' => $request->user()->getKey(),
            ],
        );

        return response()->json(['data' => $page]);
    }

    private function offerData(Request $request, ?Offer $offer = null): array
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'nullable', 'string', 'max:50', 'unique:offers,code,'.($offer?->id ?? 'NULL')],
            'category' => [$offer ? 'sometimes' : 'required', 'in:flight,hotel,tour,esim'],
            'badge' => ['sometimes', 'nullable', 'string', 'max:30'],
            'kind' => ['sometimes', 'nullable', 'string', 'max:50'],
            'title' => [$offer ? 'sometimes' : 'required'],
            'sub' => ['sometimes', 'nullable'],
            'body' => ['sometimes', 'nullable'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'target_screen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'organization_id' => ['sometimes', 'nullable', 'integer', 'exists:organizations,id'],
        ]);

        foreach (['title', 'sub', 'body'] as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = $validated[$field] === null ? null : $this->translation($validated[$field]);
            }
        }

        return $validated;
    }

    private function destinationData(Request $request, ?FeaturedDestination $destination = null): array
    {
        $validated = $request->validate([
            'region' => [$destination ? 'sometimes' : 'required', 'in:gulf,europe,asia,islands'],
            'name' => [$destination ? 'sometimes' : 'required'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'destination_of_month' => ['sometimes', 'boolean'],
            'has_visa' => ['sometimes', 'boolean'],
            'has_esim' => ['sometimes', 'boolean'],
            'from_price_cents' => ['sometimes', 'integer', 'min:0'],
            'target_screen' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        foreach (['name', 'description'] as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = $validated[$field] === null ? null : $this->translation($validated[$field]);
            }
        }

        return $validated;
    }

    private function faqData(Request $request, ?Faq $faq = null): array
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'nullable', 'string', 'max:40'],
            'question' => [$faq ? 'sometimes' : 'required'],
            'answer' => [$faq ? 'sometimes' : 'required'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        foreach (['question', 'answer'] as $field) {
            if (array_key_exists($field, $validated)) {
                $validated[$field] = $this->translation($validated[$field]);
            }
        }

        return $validated;
    }

    /**
     * Accept either a localized object or a plain string from the dashboard.
     *
     * @return array<string, string>
     */
    private function translation(mixed $value): array
    {
        if (is_array($value)) {
            return ['en' => (string) ($value['en'] ?? $value['ar'] ?? ''), 'ar' => (string) ($value['ar'] ?? $value['en'] ?? '')];
        }

        return ['en' => (string) $value, 'ar' => (string) $value];
    }
}
