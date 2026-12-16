<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisaDocumentResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,

            'label' => $this->label(),
            'label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->label()),

            'file_path' => $this->file_path,
            'original_name' => $this->original_name,
            'size_bytes' => $this->size_bytes,
            'is_optional' => $this->is_optional,

            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->status->label()),
            ],

            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}