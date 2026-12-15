<?php

namespace App\Services\Admin;

use App\Models\Partner;
use App\Models\VisaCountry;
use App\Models\VisaType;
use App\Models\VisaTypeDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class VisaCatalogService
{
    public function countries(): array
    {
        return VisaCountry::query()
            ->withCount('types')
            ->with('responsiblePartner:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (VisaCountry $c) => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->localized('name'),
                'name_i18n' => $c->bilingualRaw('name'),
                'is_active' => $c->is_active,
                'types_count' => $c->types_count,
                'responsible_partner' => $c->responsiblePartner?->name,
            ])
            ->all();
    }

   public function typesFor(VisaCountry $country): array
{
    return $country->types()
        ->with('documents')
        ->get()
        ->map(fn (VisaType $t) => [
            'id' => $t->id,
            'name' => $t->localized('name'),
            'name_i18n' => $t->bilingualRaw('name'),
            'price' => (float) $t->price,
            'summary' => $t->summary(),
            'is_active' => $t->is_active,
            'documents' => $t->documents->map(fn (VisaTypeDocument $d) => [
                'id' => $d->id,
                'name' => $d->localized('name'),
                'name_i18n' => $d->bilingualRaw('name'),
                'format' => $d->format,
                'is_required' => $d->is_required,
                'sort_order' => $d->sort_order,
            ])->values()->all(),
        ])
        ->all();
}

    public function addCountry(array $data): VisaCountry
    {
        return VisaCountry::create(VisaCountry::normalizeBilingualData($data));
    }

    public function addType(VisaCountry $country, array $data): VisaType
    {
        $data['sort_order'] = $country->types()->count();

        return $country->types()->create(VisaType::normalizeBilingualData($data));
    }

    public function updateType(VisaType $type, array $data): VisaType
    {
        $type->update(VisaType::normalizeBilingualData($data));

        return $type->fresh();
    }

    public function setResponsiblePartner(VisaCountry $country, int $partnerId): VisaCountry
    {
        $country->update(['responsible_partner_id' => Partner::query()->whereKey($partnerId)->value('id')]);

        return $country->fresh('responsiblePartner');
    }

    public function addDocument(VisaType $type, array $data): VisaTypeDocument
    {
        $data['sort_order'] = $type->documents()->count();

        return $type->documents()->create(VisaTypeDocument::normalizeBilingualData($data));
    }

 public function toggleDocument(
    VisaTypeDocument $document,
    ?bool $isRequired = null
): VisaTypeDocument {
    $document->update([
        'is_required' => $isRequired ?? ! $document->is_required,
    ]);

    return $document->fresh();
}

    /** إعادة الترتيب (drag handles في الشاشة) */
    public function reorderDocuments(VisaType $type, array $orderedIds): void
    {
        DB::transaction(function () use ($type, $orderedIds) {
            foreach (array_values($orderedIds) as $i => $id) {
                $type->documents()->whereKey($id)->update(['sort_order' => $i]);
            }
        });
    }
public function updateCountry(
    VisaCountry $country,
    array $data,
    ?UploadedFile $image = null,
    bool $removeImage = false
): VisaCountry {
    $oldImagePath = $country->image_path;
    $newImagePath = null;

    if ($image) {
        $newImagePath = $image->store('visa-countries', 'public');
        $data['image_path'] = $newImagePath;
    } elseif ($removeImage) {
        $data['image_path'] = null;
    }

    try {
        DB::transaction(function () use ($country, $data) {
            $country->update($data);
        });
    } catch (\Throwable $e) {
        if ($newImagePath) {
            Storage::disk('public')->delete($newImagePath);
        }

        throw $e;
    }

    if (($image || $removeImage) && $oldImagePath) {
        Storage::disk('public')->delete($oldImagePath);
    }

    return $country->fresh();
}
       public function deleteDocument(VisaTypeDocument $document): void
    {
        $document->delete();
    }

    public function deleteCountry(VisaCountry $country): void
    {
        DB::transaction(function () use ($country) {
            $country->delete();
        });
    }

}