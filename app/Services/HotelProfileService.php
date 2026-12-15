<?php

namespace App\Services;

use App\Models\HotelImage;
use App\Models\HotelProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class HotelProfileService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function for(User $user): HotelProfile
    {
        return HotelProfile::query()->firstOrCreate(
            ['partner_id' => $user->partner_id],
            [
                'name' => $user->partner?->name ?? 'فندق',
                'name_ar' => $user->partner?->localized('name', 'ar') ?? $user->partner?->name ?? 'فندق',
                'name_en' => $user->partner?->localized('name', 'en'),
                'city' => $user->partner?->city,
                'city_ar' => $user->partner?->localized('city', 'ar'),
                'city_en' => $user->partner?->localized('city', 'en'),
            ]
        );
    }

    public function update(User $user, array $data, ?UploadedFile $logo = null): HotelProfile
    {
        $profile = $this->for($user);

        $data = HotelProfile::normalizeBilingualData($data);
        $profile->update(collect($data)->except('images')->all());

        if (array_key_exists('images', $data)) {
            $this->syncImages($user->partner_id, $data['images']);
        }

        $this->activityLogger->log($user, 'hotel_profile', 'updated', 'حدّث ملف الفندق', $profile);

        return $profile->fresh(['images']);
    }

    /** حفظ ونشر التعديلات */
    public function publish(User $user): HotelProfile
    {
        $profile = $this->for($user);

        if (! $profile->roomTypes()->where('is_published', true)->exists()) {
            abort(422, 'أضف نوع غرفة منشورًا واحدًا على الأقل قبل النشر.');
        }

        $profile->update(['is_published' => true, 'published_at' => now()]);

        $this->activityLogger->log($user, 'hotel_profile', 'published', 'نشر ملف الفندق', $profile);

        return $profile->fresh();
    }

    private function syncImages(int $partnerId, array $files): void
    {
        DB::transaction(function () use ($partnerId, $files) {
            HotelImage::query()->where('partner_id', $partnerId)->delete();

            foreach (array_values($files) as $i => $file) {
                /** @var UploadedFile $file */
                HotelImage::query()->create([
                    'partner_id' => $partnerId,
                    'path' => $file->store("hotels/{$partnerId}/gallery", 'public'),
                    'is_cover' => $i === 0, // أول صورة هي الغلاف
                    'sort_order' => $i,
                ]);
            }
        });
    }
}
