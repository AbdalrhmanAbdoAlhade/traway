<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * تُرسل للموظف عند إنشاء حسابه أو عند إعادة إرسال بيانات الدخول.
 *
 * تحتوي الإيميل على:
 *  - اسم الموظف
 *  - البريد الإلكتروني للموظف
 *  - كلمة المرور العشوائية المؤقتة
 *  - رابط صفحة تسجيل الدخول
 *  - تنبيه بتغيير كلمة المرور بعد أول دخول
 */
class EmployeeCredentialsNotification extends Notification
{
    public function __construct(
        private readonly string $password,
        private readonly ?string $creatorName = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $loginUrl = rtrim((string) config('app.frontend_url'), '/') . '/login';

        $mail = (new MailMessage)
            ->subject('بيانات الدخول لحسابك على Traway')
            ->greeting('أهلاً ' . $notifiable->name)
            ->line('تم إنشاء حسابك على منصة Traway ويمكنك الآن تسجيل الدخول مباشرةً.');

        if ($this->creatorName) {
            $mail->line('تم إنشاء الحساب بواسطة: ' . $this->creatorName);
        }

        return $mail
            ->line(str_repeat('━', 30))
            ->line('بيانات الدخول:')
            ->line('البريد الإلكتروني: ' . $notifiable->email)
            ->line('كلمة المرور: ' . $this->password)
            ->line(str_repeat('━', 30))
            ->action('تسجيل الدخول', $loginUrl)
            ->line('نوصيك بتغيير كلمة المرور بعد أول تسجيل دخول من إعدادات الحساب.')
            ->line('للأمان، لا تشارك هذه البيانات مع أحد، واحذف هذه الرسالة بعد حفظها.');
    }
}