<?php

namespace App\Notifications;

use App\Models\PartnerRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PartnerRequestRejectedNotification extends Notification
{
    public function __construct(private readonly PartnerRequest $request)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('بخصوص طلب الانضمام ' . $this->request->request_number)
            ->greeting('أهلاً ' . $this->request->contact_name)
            ->line('نأسف، لم تتم الموافقة على طلب الانضمام الخاص بكم.')
            ->line('السبب: ' . $this->request->rejection_reason)
            ->line('تقدر تقدم طلب جديد بعد استكمال المطلوب.');
    }
}
