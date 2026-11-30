<?php

namespace App\Services\Customer;

use App\Enums\CustomerNotificationType;
use App\Models\Customer;
use App\Models\CustomerNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * إدارة إشعارات العميل:
 *  - قائمة + فلترة بالنوع / المقروء / غير المقروء.
 *  - وضع علامة مقروء (واحد / الكل / مجموعة).
 *  - حذف.
 *  - إنشاء إشعار داخلي (للخدمات الأخرى مثل الحجوزات/الدفع).
 */
class CustomerNotificationService
{
    public function list(Customer $customer, array $filters = []): LengthAwarePaginator
    {
        return $customer->notifications()
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when(($filters['unread'] ?? null) === '1' || ($filters['read'] ?? null) === '0',
                fn ($q) => $q->whereNull('read_at'))
            ->when(($filters['read'] ?? null) === '1', fn ($q) => $q->whereNotNull('read_at'))
            ->latest()
            ->paginate($filters['per_page'] ?? 20)
            ->through(fn (CustomerNotification $n) => $this->format($n));
    }

    public function show(Customer $customer, int $id): CustomerNotification
    {
        $n = $customer->notifications()->find($id);
        if (! $n) {
            throw new ModelNotFoundException(__('messages.notification_not_found'));
        }

        return $n;
    }

    public function markAsRead(Customer $customer, int $id): CustomerNotification
    {
        $n = $this->show($customer, $id);
        $n->markAsRead();

        return $n->fresh();
    }

    public function markAllAsRead(Customer $customer): int
    {
        return $customer->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markAsUnread(Customer $customer, int $id): CustomerNotification
    {
        $n = $this->show($customer, $id);
        $n->forceFill(['read_at' => null])->save();

        return $n->fresh();
    }

    public function delete(Customer $customer, int $id): bool
    {
        $n = $this->show($customer, $id);

        return $n->delete();
    }

    public function clear(Customer $customer, bool $onlyRead = false): int
    {
        return $customer->notifications()
            ->when($onlyRead, fn ($q) => $q->whereNotNull('read_at'))
            ->delete();
    }

    /** إحصائيات سريعة للشريط العلوي */
    public function stats(Customer $customer): array
    {
        $base = $customer->notifications();

        return [
            'total'   => (clone $base)->count(),
            'unread'  => (clone $base)->whereNull('read_at')->count(),
            'by_type' => (clone $base)
                ->selectRaw('type, count(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type')
                ->toArray(),
        ];
    }

    /**
     * إنشاء إشعار داخلي للعميل (يستدعيه باقي الخدمات: booking/payment/support/...).
     *
     * @param array{type:?string,category:?string,priority:?string,title:string,body:?string,action_label:?string,action_url:?string,image_url:?string,notifiable_type:?string,notifiable_id:?int,scheduled_at?:?\DateTimeInterface,expires_at?:?\DateTimeInterface} $payload
     */
    public function create(Customer $customer, array $payload): CustomerNotification
    {
        return $customer->notifications()->create([
            'type'           => $payload['type'] ?? CustomerNotificationType::System->value,
            'category'       => $payload['category'] ?? 'info',
            'priority'       => $payload['priority'] ?? 'normal',
            'title'          => $payload['title'],
            'body'           => $payload['body'] ?? null,
            'action_label'   => $payload['action_label'] ?? null,
            'action_url'     => $payload['action_url'] ?? null,
            'image_url'      => $payload['image_url'] ?? null,
            'notifiable_type' => $payload['notifiable_type'] ?? null,
            'notifiable_id'   => $payload['notifiable_id'] ?? null,
            'scheduled_at'   => $payload['scheduled_at'] ?? null,
            'expires_at'     => $payload['expires_at'] ?? null,
        ])->fresh();
    }

    public function format(CustomerNotification $n): array
    {
        return [
            'id'              => $n->id,
            'type'            => $n->type->value,
            'type_label'      => $n->type->label(),
            'icon'            => $n->type->icon(),
            'category'        => $n->category,
            'priority'        => $n->priority,
            'title'           => $n->title,
            'body'            => $n->body,
            'action_label'    => $n->action_label,
            'action_url'      => $n->action_url,
            'image_url'       => $n->image_url,
            'notifiable_type' => $n->notifiable_type,
            'notifiable_id'   => $n->notifiable_id,
            'read_at'         => $n->read_at?->toIso8601String(),
            'is_read'         => $n->isRead(),
            'is_expired'      => $n->isExpired(),
            'scheduled_at'    => $n->scheduled_at?->toIso8601String(),
            'expires_at'      => $n->expires_at?->toIso8601String(),
            'created_at'      => $n->created_at?->toIso8601String(),
        ];
    }

}
