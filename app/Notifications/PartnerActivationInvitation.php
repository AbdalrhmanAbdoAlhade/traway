<?php

namespace App\Notifications;

use App\Models\OrganizationApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PartnerActivationInvitation extends Notification
{
    public function __construct(
        public readonly OrganizationApplication $application,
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
        return (new MailMessage)
            ->subject('Activate your Traway partner account')
            ->greeting('Hello '.($this->application->responsible_name ?: 'partner'))
            ->line('Your request for '.$this->application->business_name.' has been approved.')
            ->line('Use the one-time link below to create the owner account and activate the organization.')
            ->action('Activate partner account', $this->activationUrl())
            ->line('This link expires on '.($this->application->activation_expires_at?->toDayDateTimeString() ?? 'a later date').'.')
            ->line('If you were not expecting this message, you can ignore it.');
    }

    public function activationUrl(): string
    {
        return rtrim((string) config('traway.frontend_url', 'http://localhost:3000'), '/')
            .'/partner/activate?token='.urlencode($this->plainToken);
    }
}
