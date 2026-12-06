<?php
// app/Support/TravelerResolver.php

namespace App\Support;

use App\Enums\TravelerIdType;
use App\Enums\TravelerRelationship;
use App\Exceptions\TravelerProfileIncompleteException;
use App\Models\Customer;
use App\Models\CustomerTraveler;
use Illuminate\Validation\ValidationException;

class TravelerResolver
{
    /**
     * يرجّع المسافر المطلوب، أو المسافر الذاتي لو traveler_id مش مبعوت.
     *
     * @param string[] $required من: name, phone, id_number, passport_number, passport_expiry_date
     */
    public function resolve(Customer $customer, ?int $travelerId = null, array $required = ['name']): CustomerTraveler
    {
        if ($travelerId) {
            $traveler = $customer->travelers()->find($travelerId);

            if (! $traveler) {
                throw ValidationException::withMessages([
                    'traveler_id' => [__('messages.traveler_not_found')],
                ]);
            }
        } else {
            $traveler = $this->selfTraveler($customer);
        }

        $missing = $this->missingFields($traveler, $required);

        if ($missing) {
            throw new TravelerProfileIncompleteException($traveler->id, $missing);
        }

        return $traveler;
    }

    /** المسافر الذاتي (ينشئه لو غير موجود، للحسابات القديمة) */
    public function selfTraveler(Customer $customer): CustomerTraveler
    {
        $traveler = $customer->travelers()->where('relationship', TravelerRelationship::Self->value)->first()
            ?? $customer->travelers()->where('is_primary', true)->first();

        return $traveler ?? $this->createSelf($customer);
    }

    public function createSelf(Customer $customer): CustomerTraveler
    {
        $hasPassport = filled($customer->passport_number);

        return $customer->travelers()->create([
            'full_name'            => filled($customer->name) ? $customer->name : 'Customer',
            'id_type'              => $hasPassport ? TravelerIdType::Passport->value : TravelerIdType::NationalId->value,
            'id_number'            => $hasPassport ? $customer->passport_number : '',
            'nationality'          => $customer->nationality,
            'gender'               => $customer->gender?->value,
            'birth_date'           => $customer->birth_date,
            'relationship'         => TravelerRelationship::Self->value,
            'passport_number'      => $customer->passport_number,
            'passport_expiry_date' => $customer->passport_expiry_date,
            'phone'                => $customer->phone,
            'email'                => $customer->email,
            'is_primary'           => ! $customer->travelers()->where('is_primary', true)->exists(),
        ]);
    }

    /** @return string[] */
    public function missingFields(CustomerTraveler $t, array $required): array
    {
        $missing = [];

        foreach ($required as $field) {
            $ok = match ($field) {
                'name'                 => filled($t->full_name) && $t->full_name !== 'Customer',
                'phone'                => filled($t->phone),
                'id_number'            => filled($t->id_number),
                'passport_number'      => filled($t->passport_number),
                'passport_expiry_date' => $t->passport_expiry_date !== null,
                default                => true,
            };

            if (! $ok) {
                $missing[] = $field;
            }
        }

        return $missing;
    }
}