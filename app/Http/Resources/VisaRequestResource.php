<?php

namespace App\Http\Resources;

use App\Models\VisaRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisaRequestResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'client_name' => $this->client_name,
            'country' => ['code' => $this->country_code, 'label' => VisaRequest::SUPPORTED_COUNTRIES[$this->country_code] ?? $this->country_code],
            'visa_type' => ['value' => $this->visa_type->value, 'label' => $this->visa_type->label()],
            'catalog_type' => $this->whenLoaded('type', fn () => $this->type ? [
                'id' => $this->type->id,
                'name' => $this->type->name,
                'name_i18n' => $this->whenAdmin($this->type->bilingualRaw('name')),
            ] : null),
            'visa_offering_id' => $this->visa_offering_id,
            'amount' => $this->amount !== null ? (float) $this->amount : null,
            'commission_amount' => $this->commission_amount !== null ? (float) $this->commission_amount : null,
            'validity_days' => $this->validity_days,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'progress' => $this->when(isset($this->id), fn () => $this->progress()),
            'documents' => VisaDocumentResource::collection($this->whenLoaded('documents')),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}