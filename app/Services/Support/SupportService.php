<?php

namespace App\Services\Support;

use App\Events\Support\SupportTicketReplied;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportService
{
    public const STATUSES = [
        SupportTicket::STATUS_OPEN,
        SupportTicket::STATUS_PENDING,
        SupportTicket::STATUS_RESOLVED,
        SupportTicket::STATUS_CLOSED,
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @param  array{subject:string,category?:?string,booking_id?:?int,body:string}  $data
     */
    public function create(User $user, array $data): SupportTicket
    {
        if (! empty($data['booking_id'])) {
            $ownsBooking = Booking::query()
                ->whereKey($data['booking_id'])
                ->where('user_id', $user->getKey())
                ->exists();

            if (! $ownsBooking) {
                throw new BusinessRuleException('The selected booking does not belong to you.');
            }
        }

        return DB::transaction(function () use ($user, $data) {
            $ticket = SupportTicket::create([
                'reference' => $this->newReference(),
                'user_id' => $user->getKey(),
                'booking_id' => $data['booking_id'] ?? null,
                'subject' => $data['subject'],
                'category' => $data['category'] ?? SupportTicket::CATEGORY_OTHER,
                'status' => SupportTicket::STATUS_OPEN,
                'priority' => 'normal',
                'last_reply_at' => now(),
            ]);

            $ticket->messages()->create([
                'sender_id' => $user->getKey(),
                'sender_type' => SupportTicketMessage::SENDER_CUSTOMER,
                'body' => $data['body'],
            ]);

            $this->notifications->sendToPlatformStaff(
                'support_ticket',
                'New support ticket',
                $ticket->reference.' · '.$ticket->subject,
                [
                    'support_ticket_id' => $ticket->getKey(),
                    'reference' => $ticket->reference,
                    'target' => ['screen' => 'AdminSupport', 'id' => $ticket->getKey()],
                ],
            );

            return $ticket->load('messages');
        });
    }

    public function reply(
        SupportTicket $ticket,
        User $sender,
        string $body,
        string $senderType = SupportTicketMessage::SENDER_CUSTOMER,
        bool $internal = false,
    ): SupportTicketMessage {
        if ($ticket->status === SupportTicket::STATUS_CLOSED) {
            throw new BusinessRuleException('A closed support ticket cannot receive messages.');
        }

        if ($senderType === SupportTicketMessage::SENDER_CUSTOMER
            && (int) $ticket->user_id !== (int) $sender->getKey()) {
            abort(404);
        }

        $message = DB::transaction(function () use ($ticket, $sender, $body, $senderType, $internal) {
            $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->getKey());

            $message = $locked->messages()->create([
                'sender_id' => $sender->getKey(),
                'sender_type' => $senderType,
                'body' => $body,
                'is_internal' => $internal,
            ]);

            $locked->forceFill([
                'status' => $senderType === SupportTicketMessage::SENDER_STAFF
                    ? SupportTicket::STATUS_PENDING
                    : SupportTicket::STATUS_OPEN,
                'last_reply_at' => now(),
            ])->save();

            return $message;
        });

        if (! $internal) {
            $target = $senderType === SupportTicketMessage::SENDER_STAFF
                ? $ticket->user
                : $this->platformRecipient();

            if ($target !== null) {
                $this->notifications->send(
                    $target,
                    'support_ticket',
                    'Support ticket updated',
                    $ticket->reference.' · '.$ticket->subject,
                    [
                        'support_ticket_id' => $ticket->getKey(),
                        'reference' => $ticket->reference,
                        'target' => ['screen' => 'LiveChat', 'id' => $ticket->getKey()],
                    ],
                );
            }
        }

        event(new SupportTicketReplied($ticket, $message));

        return $message;
    }

    public function changeStatus(SupportTicket $ticket, string $status): SupportTicket
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw new BusinessRuleException('Unsupported support ticket status.');
        }

        $ticket->forceFill([
            'status' => $status,
            'closed_at' => $status === SupportTicket::STATUS_CLOSED ? now() : null,
        ])->save();

        return $ticket->refresh();
    }

    private function platformRecipient(): ?User
    {
        return User::query()
            ->whereHas('memberships', fn ($query) => $query
                ->where('status', 'active')
                ->whereHas('organization', fn ($org) => $org->where('type', 'platform')))
            ->orderBy('id')
            ->first();
    }

    private function newReference(): string
    {
        do {
            $reference = 'SUP-'.Str::upper(Str::random(6));
        } while (SupportTicket::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
