<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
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
        $url = rtrim(config('app.frontend_url'), '/')
            . '/reset-password?token=' . $this->token
            . '&email=' . urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('إعادة تعيين كلمة المرور - Traway')
            ->greeting('أهلاً ' . $notifiable->name)
            ->line('وصلنا طلب لإعادة تعيين كلمة المرور الخاصة بحسابك.')
            ->action('تعيين كلمة مرور جديدة', $url)
            ->line('الرابط صالح لمدة ساعة واحدة فقط.')
            ->line('لو مطلبتش ده، تجاهل الرسالة.');
    }
}
