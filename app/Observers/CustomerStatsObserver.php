<?php

namespace App\Observers;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

/**
 * يحدّث إحصائيات العميل (bookings_count / total_spent / last_activity_at)
 * تلقائياً كل ما حجز أو طلب مربوط بيه يتعمل أو يتعدل أو يتحذف أو يتسترجع.
 */
class CustomerStatsObserver
{
    public function saved(Model $model): void
    {
        $this->refresh($model->getAttribute('customer_id'));

        // لو الحجز اتنقل لعميل تاني: نحدّث العميل القديم كمان
        if ($model->wasChanged('customer_id')) {
            $this->refresh($model->getOriginal('customer_id'));
        }
    }

    public function deleted(Model $model): void
    {
        $this->refresh($model->getAttribute('customer_id'));
    }

    public function restored(Model $model): void
    {
        $this->refresh($model->getAttribute('customer_id'));
    }

    private function refresh(mixed $customerId): void
    {
        if (! $customerId) {
            return;
        }

        Customer::query()->find($customerId)?->recalculate();
    }
}