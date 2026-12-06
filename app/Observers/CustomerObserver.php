<?php

namespace App\Observers;

use App\Enums\TravelerIdType;
use App\Enums\TravelerRelationship;
use App\Models\Customer;
use App\Support\TravelerResolver;

class CustomerObserver
{
    public function created(Customer $customer): void
    {
        app(TravelerResolver::class)->createSelf($customer);
    }

    /**
     * لما العميل يحدّث بياناته: نملأ الحقول الفاضية في مسافره الذاتي فقط،
     * ومنكتبش فوق حاجة المستخدم عدّلها بنفسه.
     */
    public function updated(Customer $customer): void
    {
        $self = $customer->travelers()
            ->where('relationship', TravelerRelationship::Self->value)
            ->first();

        if (! $self) {
            return;
        }

        $updates = [];

        if (filled($customer->name) && ($self->full_name === 'Customer' || blank($self->full_name))) {
            $updates['full_name'] = $customer->name;
        }
        foreach (['phone', 'email', 'nationality', 'passport_number', 'passport_expiry_date'] as $field) {
            if (blank($self->{$field}) && filled($customer->{$field})) {
                $updates[$field] = $customer->{$field};
            }
        }
        if (blank($self->id_number) && filled($customer->passport_number)) {
            $updates['id_number'] = $customer->passport_number;
            $updates['id_type']   = TravelerIdType::Passport->value;
        }

        if ($updates) {
            $self->forceFill($updates)->save();
        }
    }
}