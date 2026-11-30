<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ActivateAccountNotification extends Notification
{
    public function __construct(private readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(config('app.frontend_url'), '/') . '/activate-account?token=' . $this->token;

        return (new MailMessage)
            ->subject('تفعيل حسابك على Traway')
            ->greeting('أهلاً ' . $notifiable->name)
            ->line('تم تجهيز حسابك على منصة Traway. اضغط على الزر لتحديد كلمة المرور وتفعيل الحساب.')
            ->action('تفعيل الحساب', $url)
            ->line('الرابط صالح لمدة 72 ساعة.');
    }
}
