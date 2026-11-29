<?php

namespace App\Notifications;

use App\Models\Membership;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitation extends Notification
{
    public function __construct(
        public readonly Membership $membership,
        public readonly string $plainToken,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $organization = $this->membership->organization;
        $inviter = $this->membership->inviter;

        return (new MailMessage)
            ->subject('You are invited to join '.($organization?->name ?? 'an organization'))
            ->greeting('Hello '.($this->membership->user?->name ?? ''))
            ->line(($inviter?->name ?? 'An administrator').' invited you to join '.($organization?->name ?? 'their organization').'.')
            ->action('Accept invitation', $this->acceptUrl())
            ->line('This invitation expires on '.($this->membership->invitation_expires_at?->toDayDateTimeString() ?? 'a later date').'.')
            ->line('If you were not expecting this invitation, you can ignore this email.');
    }

    public function acceptUrl(): string
    {
        return rtrim((string) config('traway.frontend_url', 'http://localhost:3000'), '/')
            .'/invitations/'.$this->plainToken.'/accept';
    }
}
