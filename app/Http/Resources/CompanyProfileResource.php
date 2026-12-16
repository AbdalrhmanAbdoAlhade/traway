<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyProfileResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        $partner = $this->partner;

        return [
            'partner_id' => $this->partner_id,

            'company_name' => $partner
                ? $this->localizedPartnerName($partner)
                : null,

            'company_name_i18n' => $this->whenAdmin(
                $partner?->bilingualRaw('name')
            ),

            'logo' => $this->logo_path,
            'license_number' => $this->license_number,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,

            'about' => $this->localized('about'),
            'about_i18n' => $this->whenAdmin(
                $this->bilingualRaw('about')
            ),

            'bank' => [
                'bank_name' => $this->bank_name,
                'account_name' => $this->account_name,
                'iban' => $this->iban,
                'currency' => $this->currency,
            ],

            'documents' => $this->whenLoaded(
                'documents',
                fn () => $this->documents->map(fn ($d) => [
                    'type' => $d->type,
                    'file_path' => $d->file_path,
                    'original_name' => $d->original_name,
                ])
            ),
        ];
    }

    private function localizedPartnerName($partner): mixed
    {
        if (! method_exists($partner, 'localized')) {
            return $partner->name;
        }

        return request()->attributes->get('is_admin_request', false)
            ? $partner->bilingualRaw('name')
            : $partner->localized('name');
    }
}
