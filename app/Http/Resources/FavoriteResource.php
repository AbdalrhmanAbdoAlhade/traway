<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FavoriteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = $this->favorite_type;

        $target = null;
        if ($this->relationLoaded('favoritable') && $this->favoritable) {
            $target = [
                'id'      => $this->favoritable->id,
                'class'   => class_basename($this->favoritable),
                'preview' => $this->favoritable->only(['id', 'name', 'title', 'destination']) ?? [],
            ];
        }

        return [
            'id'                  => $this->id,
            'favorite_type'       => $type?->value,
            'favorite_type_label' => $type?->label(),
            'favoritable_type'    => $this->favoritable_type,
            'favoritable_id'      => $this->favoritable_id,
            'note'                => $this->note,
            'target'              => $target,
            'created_at'          => $this->created_at?->toIso8601String(),
        ];
    }
}
