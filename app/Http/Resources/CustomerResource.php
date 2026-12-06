<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'email'                => $this->email,
            'email_verified'       => $this->isEmailVerified(),
            'phone'                => $this->phone,
            'passport_number'      => $this->passport_number,
            'passport_expiry_date' => $this->passport_expiry_date?->format('Y-m-d'),
            'nationality'          => $this->nationality,
            'country_code'         => $this->country_code,
            'city'                 => $this->city,
            'gender'               => $this->gender?->value,
            'gender_label'         => $this->gender?->label(),
            'birth_date'           => $this->birth_date?->toIso8601String(),
            'locale'               => $this->locale,
            'avatar'               => $this->avatar,
            'avatar_url'           => $this->avatar
                ? Storage::disk('public')->url($this->avatar)
                : null,
            'status'               => $this->status,
            'marketing_consent'    => $this->marketing_consent,

            'bookings_count'       => $this->bookings_count ?? 0,
            'total_spent'          => (float) $this->total_spent,
            'favorites_count'      => $this->favorites_count ?? $this->favorites()->count(),
            'unread_notifications' => $this->notifications_count ?? $this->notifications()->whereNull('read_at')->count(),
            'open_tickets'         => $this->support_tickets_count ?? $this->supportTickets()->open()->count(),
            'travelers_count'      => $this->travelers_count ?? $this->travelers()->count(),

            'last_activity_at'     => $this->last_activity_at?->toIso8601String(),
            'last_login_at'        => $this->last_login_at?->toIso8601String(),
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }
}
