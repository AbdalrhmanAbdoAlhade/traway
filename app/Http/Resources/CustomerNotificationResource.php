<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerNotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'type'            => $this->type->value,
            'type_label'      => $this->type->label(),
            'icon'            => $this->type->icon(),
            'category'        => $this->category,
            'priority'        => $this->priority,
            'title'           => $this->title,
            'body'            => $this->body,
            'action_label'    => $this->action_label,
            'action_url'      => $this->action_url,
            'image_url'       => $this->image_url,
            'notifiable_type' => $this->notifiable_type,
            'notifiable_id'   => $this->notifiable_id,
            'is_read'         => $this->isRead(),
            'is_expired'      => $this->isExpired(),
            'read_at'         => $this->read_at?->toIso8601String(),
            'scheduled_at'    => $this->scheduled_at?->toIso8601String(),
            'expires_at'      => $this->expires_at?->toIso8601String(),
            'created_at'      => $this->created_at?->toIso8601String(),
        ];
    }
}
