<?php

namespace App\Services\Customer;

use App\Enums\SupportReplySenderType;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use App\Models\Customer;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * إدارة تذاكر الدعم الفني للعميل:
 *  - إنشاء تذكرة + الرد الأول.
 *  - قائمة تذاكر العميل + فلترة بالحالة/الأولوية.
 *  - تفاصيل تذكرة + كل الردود.
 *  - رد العميل على التذكرة.
 *  - إعادة فتح تذكرة بعد الإغلاق.
 *  - تقييم التذكرة بعد الإغلاق.
 */
class CustomerSupportService
{
    public function list(Customer $customer, array $filters = []): LengthAwarePaginator
    {
        return $customer->supportTickets()
            ->withCount('replies')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['priority'] ?? null, fn ($q, $p) => $q->where('priority', $p))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('reference', 'like', "%{$s}%")
                        ->orWhere('subject', 'like', "%{$s}%");
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (SupportTicket $t) => $this->formatListItem($t));
    }

    public function show(Customer $customer, int $id): SupportTicket
    {
        $ticket = $customer->supportTickets()->with(['replies.customer', 'assignedTo'])->find($id);

        if (! $ticket) {
            throw new ModelNotFoundException(__('messages.ticket_not_found'));
        }

        return $ticket;
    }

    public function create(Customer $customer, array $data): SupportTicket
    {
        $ticket = $customer->supportTickets()->create([
            'reference'   => SupportTicket::generateReference(),
            'subject'     => $data['subject'],
            'description' => $data['description'] ?? null,
            'category'    => $data['category'] ?? SupportTicketCategory::General->value,
            'priority'    => $data['priority'] ?? SupportTicketPriority::Normal->value,
            'status'      => SupportTicketStatus::Open->value,
            'related_type' => $data['related_type'] ?? null,
            'related_id'   => $data['related_id'] ?? null,
            'last_reply_at' => now(),
        ]);

        // أول رد من العميل يحمل الوصف التفصيلي (إن وُجد)
        if (! empty($data['description'])) {
            $this->addReplyRecord($ticket, $customer, [
                'body'          => $data['description'],
                'sender_type'   => SupportReplySenderType::Customer->value,
                'attachment_path' => $data['attachment_path'] ?? null,
            ]);
        }

        return $ticket->fresh(['replies']);
    }

    /** رد العميل على تذكرة */
    public function reply(Customer $customer, int $ticketId, array $data): SupportTicketReply
    {
        $ticket = $this->show($customer, $ticketId);

        if (! $ticket->status->customerCanReply()) {
            throw ValidationException::withMessages([
                'ticket' => [__('messages.ticket_not_replyable')],
            ]);
        }

        $reply = $this->addReplyRecord($ticket, $customer, [
            'body'             => $data['body'],
            'sender_type'      => SupportReplySenderType::Customer->value,
            'attachment_path'  => $data['attachment_path'] ?? null,
        ]);

        // تحديث حالة التذكرة: انتظار الدعم + آخر رد
        $ticket->forceFill([
            'status'          => SupportTicketStatus::PendingAgent->value,
            'last_reply_at'   => now(),
        ])->save();

        return $reply->load('ticket');
    }

    /** إعادة فتح تذكرة مغلقة/محلولة بواسطة العميل */
    public function reopen(Customer $customer, int $ticketId, ?string $reason = null): SupportTicket
    {
        $ticket = $this->show($customer, $ticketId);

        if (! $ticket->canReopen()) {
            throw ValidationException::withMessages([
                'ticket' => [__('messages.ticket_cannot_reopen')],
            ]);
        }

        $ticket->forceFill([
            'status'        => SupportTicketStatus::Reopened->value,
            'resolved_at'   => null,
            'closed_at'     => null,
            'last_reply_at' => now(),
        ])->save();

        if ($reason) {
            $this->addReplyRecord($ticket, $customer, [
                'body'         => __('messages.ticket_reopened_reason') . ': ' . $reason,
                'sender_type'  => SupportReplySenderType::Customer->value,
            ]);
        }

        return $ticket->fresh(['replies']);
    }

    /** تقييم التذكرة بعد الإغلاق */
    public function rate(Customer $customer, int $ticketId, int $rating, ?string $feedback = null): SupportTicket
    {
        $ticket = $this->show($customer, $ticketId);

        if ($ticket->status !== SupportTicketStatus::Closed && $ticket->status !== SupportTicketStatus::Resolved) {
            throw ValidationException::withMessages([
                'ticket' => [__('messages.ticket_not_rateable')],
            ]);
        }

        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages([
                'rating' => [__('messages.invalid_rating')],
            ]);
        }

        $ticket->forceFill([
            'customer_rating'   => $rating,
            'customer_feedback' => $feedback,
        ])->save();

        return $ticket->fresh();
    }

    /** رفع مرفق مع الرد — يُرجِع المسار النسبي */
    public function uploadAttachment(Customer $customer, int $ticketId, string $fileContent, string $extension = 'pdf'): string
    {
        $this->show($customer, $ticketId);

        $path = "support/{$customer->id}/{$ticketId}-" . Str::random(8) . ".{$extension}";
        Storage::disk('public')->put($path, $fileContent);

        return $path;
    }

    // ===== Helpers =====

    private function addReplyRecord(SupportTicket $ticket, Customer $customer, array $data): SupportTicketReply
    {
        $reply = $ticket->replies()->create([
            'sender_type'    => $data['sender_type'],
            'customer_id'    => $customer->id,
            'user_id'        => null,
            'body'           => $data['body'],
            'attachment_path' => $data['attachment_path'] ?? null,
            'is_internal_note' => false,
        ]);

        $ticket->forceFill([
            'last_reply_at' => now(),
        ])->save();
        $ticket->increment('replies_count');

        return $reply;
    }

    public function formatListItem(SupportTicket $t): array
    {
        return [
            'id'             => $t->id,
            'reference'      => $t->reference,
            'subject'        => $t->subject,
            'category'       => $t->category->value,
            'category_label' => $t->category->label(),
            'status'         => $t->status->value,
            'status_label'   => $t->status->label(),
            'priority'       => $t->priority->value,
            'priority_label' => $t->priority->label(),
            'replies_count'  => $t->replies_count,
            'last_reply_at'  => $t->last_reply_at?->toIso8601String(),
            'created_at'     => $t->created_at?->toIso8601String(),
        ];
    }

    public function formatDetail(SupportTicket $t): array
    {
        return array_merge($this->formatListItem($t), [
            'description'      => $t->description,
            'related_type'     => $t->related_type,
            'related_id'       => $t->related_id,
            'assigned_to'      => $t->assignedTo ? [
                'id'   => $t->assignedTo->id,
                'name' => $t->assignedTo->name,
            ] : null,
            'first_response_at' => $t->first_response_at?->toIso8601String(),
            'resolved_at'       => $t->resolved_at?->toIso8601String(),
            'closed_at'         => $t->closed_at?->toIso8601String(),
            'customer_rating'   => $t->customer_rating,
            'customer_feedback' => $t->customer_feedback,
            'replies'           => $t->replies->map(fn ($r) => $this->formatReply($r))->values()->all(),
        ]);
    }

    private function formatReply(SupportTicketReply $r): array
    {
        return [
            'id'              => $r->id,
            'sender_type'     => $r->sender_type->value,
            'sender_label'    => $r->sender_type->label(),
            'customer_id'     => $r->customer_id,
            'user_id'         => $r->user_id,
            'body'            => $r->body,
            'attachment_url'  => $r->attachment_path ? \App\Support\MediaUrl::public($r->attachment_path) : null,
            'is_internal_note' => $r->is_internal_note,
            'created_at'      => $r->created_at?->toIso8601String(),
        ];
    }
}
