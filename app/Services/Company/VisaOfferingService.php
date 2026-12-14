<?php

namespace App\Services\Company;

use App\Models\VisaOffering;
use App\Models\VisaType;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VisaOfferingService
{
    private const WITH = ['type.country:id,code,name,name_ar,name_en', 'documents'];

    public function list(int $partnerId): array
    {
        return VisaOffering::query()
            ->where('partner_id', $partnerId)
            ->with(self::WITH)
            ->latest()
            ->get()
            ->map(fn (VisaOffering $o) => $this->format($o))
            ->all();
    }

    public function create(int $partnerId, array $data): VisaOffering
    {
        $type = VisaType::query()
            ->with('documents')
            ->where('is_active', true)
            ->find($data['visa_type_id']);

        if (! $type) {
            throw ValidationException::withMessages([
                'visa_type_id' => [__('messages.visa_type_not_found')],
            ]);
        }

        $exists = VisaOffering::query()
            ->where('visa_type_id', $type->id)
            ->where('partner_id', $partnerId)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'visa_type_id' => [__('messages.visa_offering_exists')],
            ]);
        }

        return DB::transaction(function () use ($data, $type, $partnerId) {
            $offering = VisaOffering::create([
                'visa_type_id' => $type->id,
                'partner_id' => $partnerId,
                'price' => $data['price'],
                'processing_days_min' => $data['processing_days_min'] ?? $type->processing_days_min,
                'processing_days_max' => $data['processing_days_max'] ?? $type->processing_days_max,
                'is_active' => $data['is_active'] ?? true,
            ]);

            // لو الشركة ما بعتتش مستندات ننسخ الافتراضية من النوع
            $documents = $data['documents']
                ?? $type->documents->map(fn ($d) => [
                    'name' => $d->getRawOriginal('name'),
                    'name_ar' => $d->getRawOriginal('name_ar'),
                    'name_en' => $d->getRawOriginal('name_en'),
                    'code' => $d->code,
                    'format' => $d->format,
                    'is_required' => $d->is_required,
                ])->all();

            $this->syncDocuments($offering, $documents);

            return $offering->load(self::WITH);
        });
    }

    public function update(VisaOffering $offering, array $data): VisaOffering
    {
        return DB::transaction(function () use ($offering, $data) {
            $offering->update(Arr::only($data, [
                'price', 'processing_days_min', 'processing_days_max', 'is_active',
            ]));

            if (array_key_exists('documents', $data)) {
                $this->syncDocuments($offering, $data['documents']);
            }

            return $offering->fresh(self::WITH);
        });
    }

    public function delete(VisaOffering $offering): void
    {
        DB::transaction(function () use ($offering) {
            $offering->documents()->delete();
            $offering->delete();
        });
    }

    public function format(VisaOffering $o): array
    {
        return [
            'id' => $o->id,
            'visa_type_id' => $o->visa_type_id,
            'type' => $o->type ? [
                'id' => $o->type->id,
                'name' => $o->type->name,
                'code' => $o->type->code,
                'stay_days' => $o->type->stay_days,
                'entries' => $o->type->entries,
            ] : null,
            'country' => $o->type?->country ? [
                'id' => $o->type->country->id,
                'code' => $o->type->country->code,
                'name' => $o->type->country->name,
            ] : null,
            'price' => (float) $o->price,
            'processing_days_min' => $o->processing_days_min,
            'processing_days_max' => $o->processing_days_max,
            'is_active' => (bool) $o->is_active,
            'documents' => $o->documents->map(fn ($d) => [
                'id' => $d->id,
                'code' => $d->code,
                'name' => $d->name,
                'name_i18n' => $d->bilingualRaw('name'),
                'format' => $d->format,
                'is_required' => (bool) $d->is_required,
                'sort_order' => (int) $d->sort_order,
            ])->values()->all(),
        ];
    }

    /** استبدال مستندات العرض بالقائمة المبعوتة (الترتيب = ترتيب المصفوفة) */
    private function syncDocuments(VisaOffering $offering, array $documents): void
    {
        $offering->documents()->delete();

        foreach (array_values($documents) as $i => $doc) {
            $payload = [
                'name' => $doc['name'] ?? $doc['name_ar'] ?? $doc['name_en'] ?? null,
                'name_ar' => $doc['name_ar'] ?? null,
                'name_en' => $doc['name_en'] ?? null,
                'code' => $doc['code'] ?? null,
                'format' => $doc['format'] ?? 'PDF',
                'is_required' => $doc['is_required'] ?? true,
                'sort_order' => $i,
            ];

            $offering->documents()->create(
                \App\Models\VisaOfferingDocument::normalizeBilingualData($payload)
            );
        }
    }
}