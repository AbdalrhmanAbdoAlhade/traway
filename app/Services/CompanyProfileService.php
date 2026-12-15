<?php

namespace App\Services;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CompanyProfileService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function for(User $user): CompanyProfile
    {
        return CompanyProfile::query()->firstOrCreate(
            ['partner_id' => $user->partner_id],
            ['email' => $user->email, 'phone' => $user->phone]
        );
    }

    public function update(User $user, array $data, ?UploadedFile $logo = null): CompanyProfile
    {
        $profile = $this->for($user);

        $data = CompanyProfile::normalizeBilingualData($data);

        DB::transaction(function () use ($profile, $data, $logo) {
            $profile->update($data);

            if ($logo) {
                $profile->update(['logo_path' => $logo->store('logos', 'public')]);
            }
        });

        $this->activityLogger->log($user, 'settings', 'updated', 'حدّث بيانات الشركة');

        return $profile->fresh('documents');
    }

    public function updateBank(User $user, array $data): CompanyProfile
    {
        $profile = $this->for($user);
        $profile->update($data);

        $this->activityLogger->log($user, 'settings', 'bank_updated', 'حدّث بيانات الحساب البنكي');

        return $profile->fresh();
    }

    public function addDocument(User $user, string $type, UploadedFile $file): CompanyProfile
    {
        $profile = $this->for($user);

        $profile->documents()->updateOrCreate(
            ['type' => $type],
            ['file_path' => $file->store("company-docs/{$profile->partner_id}", 'public'), 'original_name' => $file->getClientOriginalName()]
        );

        $this->activityLogger->log($user, 'settings', 'document_uploaded', "رفع مستند «{$type}»");

        return $profile->fresh('documents');
    }
}
