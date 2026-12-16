<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelBookingResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'partner_id' => $this->partner_id,

            'guest' => [
                'name' => $this->guest_name,
                'phone' => $this->guest_phone,
                'email' => $this->guest_email,
                'adults' => $this->adults,
                'children' => $this->children,
            ],

            'room_type' => $this->whenLoaded('roomType', fn () => $this->roomType ? [
                'id' => $this->roomType->id,
                'name' => $this->roomTypeName(),
                'name_i18n' => $this->whenAdmin($this->roomType->bilingualRaw('name')),
            ] : null),

            'room' => $this->whenLoaded('room', fn () => $this->room ? [
                'id' => $this->room->id,
            ] : null),

            'check_in' => $this->check_in?->toDateString(),
            'check_out' => $this->check_out?->toDateString(),
            'nights' => $this->nights,
            'arrival_time' => $this->arrival_time,

            'total_amount' => (float) $this->total_amount,
            'commission_amount' => $this->commission_amount !== null ? (float) $this->commission_amount : null,

            'source' => [
                'value' => $this->source->value,
                'label' => $this->source->label(),
            ],

            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->status->label()),
            ],

            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * الإدارة والتشغيل: {ar, en}. العميل: اللغة المحددة فقط.
     */
    private function roomTypeName(): mixed
    {
        return $this->isAdminRequest()
            ? $this->roomType->bilingualRaw('name')
            : $this->roomType->localized('name');
    }
}