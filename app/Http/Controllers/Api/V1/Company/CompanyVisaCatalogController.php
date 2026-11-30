<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Models\VisaCountry;
use App\Models\VisaType;
use Illuminate\Http\JsonResponse;

/**
 * كتالوج التأشيرات للشركة — واجهة قراءة فقط.
 * الشركة تشوف الدول + أنواع التأشيرات + المستندات المطلوبة،
 * وتختار منها عند إنشاء طلب تأشيرة لعميل.
 */
class CompanyVisaCatalogController extends Controller
{
    /** قائمة الدول النشطة + عدد الأنواع لكل دولة */
    public function countries(): JsonResponse
    {
        $countries = VisaCountry::query()
            ->where('is_active', true)
            ->withCount(['types' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(fn (VisaCountry $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'types_count' => $c->types_count,
            ]);

        return response()->json([
            'total' => $countries->count(),
            'data' => $countries,
        ]);
    }

    /** أنواع التأشيرات لدولة محددة + المستندات المطلوبة لكل نوع */
    public function types(VisaCountry $country): JsonResponse
    {
        $types = VisaType::query()
            ->where('visa_country_id', $country->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['documents' => fn ($q) => $q->where('is_required', true)->orderBy('sort_order')])
            ->get()
            ->map(fn (VisaType $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'price' => (float) $t->price,
                'stay_days' => $t->stay_days,
                'processing_days_min' => $t->processing_days_min,
                'processing_days_max' => $t->processing_days_max,
                'entries' => $t->entries,
                'required_documents' => $t->documents->map(fn ($d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'format' => $d->format,
                    'is_required' => $d->is_required,
                ]),
            ]);

        return response()->json([
            'country' => [
                'id' => $country->id,
                'code' => $country->code,
                'name' => $country->name,
            ],
            'types' => $types,
        ]);
    }

    /** تفاصيل نوع تأشيرة واحد + كل مستنداته */
    public function showType(VisaType $type): JsonResponse
    {
        $type->load(['documents' => fn ($q) => $q->orderBy('sort_order'), 'country']);

        return response()->json([
            'data' => [
                'id' => $type->id,
                'name' => $type->name,
                'country' => [
                    'id' => $type->country?->id,
                    'code' => $type->country?->code,
                    'name' => $type->country?->name,
                ],
                'price' => (float) $type->price,
                'stay_days' => $type->stay_days,
                'processing_days_min' => $type->processing_days_min,
                'processing_days_max' => $type->processing_days_max,
                'entries' => $type->entries,
                'documents' => $type->documents->map(fn ($d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'format' => $d->format,
                    'is_required' => $d->is_required,
                ]),
            ],
        ]);
    }
}
