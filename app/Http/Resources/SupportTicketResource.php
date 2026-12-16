<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SupportTicketResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        $replies = $this->whenLoaded('replies', fn () => $this->replies->map(fn ($r) => [
            'id'               => $r->id,
            'sender_type'      => $r->sender_type->value,
            'sender_label'     => $r->sender_type->label(),
            'sender_label_i18n' => $this->bothLocalesWhenAdmin(fn () => $r->sender_type->label()),
            'body'             => $r->body,
            'attachment_url'   => $r->attachment_path ? Storage::disk('public')->url($r->attachment_path) : null,
            'is_internal_note' => $r->is_internal_note,
            'created_at'       => $r->created_at?->toIso8601String(),
        ])->values()->all());

        return [
            'id'                => $this->id,
            'reference'         => $this->reference,
            'subject'           => $this->subject,
            'description'       => $this->description,

            'category'          => $this->category->value,
            'category_label'    => $this->category->label(),
            'category_label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->category->label()),

            'status'            => $this->status->value,
            'status_label'      => $this->status->label(),
            'status_label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->status->label()),

            'priority'          => $this->priority->value,
            'priority_label'    => $this->priority->label(),
            'priority_label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->priority->label()),

            'related_type'      => $this->related_type,
            'related_id'        => $this->related_id,
            'assigned_to'       => $this->whenLoaded('assignedTo', fn () => $this->assignedTo ? [
                'id'   => $this->assignedTo->id,
                'name' => $this->assignedTo->name,
            ] : null),
            'replies_count'     => $this->replies_count,
            'replies'           => $replies,
            'first_response_at' => $this->first_response_at?->toIso8601String(),
            'resolved_at'       => $this->resolved_at?->toIso8601String(),
            'closed_at'         => $this->closed_at?->toIso8601String(),
            'last_reply_at'     => $this->last_reply_at?->toIso8601String(),
            'customer_rating'   => $this->customer_rating,
            'customer_feedback' => $this->customer_feedback,
            'created_at'        => $this->created_at?->toIso8601String(),
        ];
    }
}