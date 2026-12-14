<?php

namespace App\Services;

use App\Models\RoomType;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class RoomTypeService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function list(User $user, array $filters): LengthAwarePaginator
    {
        return RoomType::query()
            ->where('partner_id', $user->partner_id)
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(function ($sub) use ($s) {
                $sub->where('name_ar', 'like', "%{$s}%")
                    ->orWhere('name_en', 'like', "%{$s}%")
                    ->orWhere('bed_type_ar', 'like', "%{$s}%")
                    ->orWhere('bed_type_en', 'like', "%{$s}%");
            }))
            ->when(isset($filters['published']), fn ($q) => $q->where('is_published', (bool) $filters['published']))
            ->orderBy('base_price')
            ->paginate($filters['per_page'] ?? 12);
    }

    public function create(User $user, array $data, ?UploadedFile $image = null): RoomType
    {
        $roomType = DB::transaction(function () use ($user, $data, $image) {
            $roomType = RoomType::create([
                'partner_id' => $user->partner_id,
                ...collect($data)->except('image')->all(),
                'is_published' => false, // يبدأ غير منشور زي الكروت في الـ UI
            ]);

            if ($image) {
                $roomType->update(['image_path' => $image->store("hotels/{$user->partner_id}/rooms", 'public')]);
            }

            return $roomType;
        });

        $this->activityLogger->log($user, 'rooms', 'created', "أضاف نوع غرفة «{$roomType->name}»", $roomType);

        return $roomType;
    }

    public function update(User $user, RoomType $roomType, array $data, ?UploadedFile $image = null): RoomType
    {
        $this->ensureSamePartner($user, $roomType);

        DB::transaction(function () use ($roomType, $data, $image) {
            $roomType->update(collect($data)->except('image')->all());

            if ($image) {
                $roomType->update(['image_path' => $image->store("hotels/{$roomType->partner_id}/rooms", 'public')]);
            }
        });

        $this->activityLogger->log($user, 'rooms', 'updated', "حدّث نوع غرفة «{$roomType->name}»", $roomType);

        return $roomType->fresh();
    }

    public function togglePublish(User $user, RoomType $roomType): RoomType
    {
        $this->ensureSamePartner($user, $roomType);

        $roomType->update(['is_published' => ! $roomType->is_published]);

        return $roomType->fresh();
    }

    public function delete(User $user, RoomType $roomType): void
    {
        $this->ensureSamePartner($user, $roomType);

        $roomType->delete();
        $this->activityLogger->log($user, 'rooms', 'deleted', "حذف نوع غرفة «{$roomType->name}»", $roomType);
    }

    private function ensureSamePartner(User $user, RoomType $roomType): void
    {
        if ($roomType->partner_id !== $user->partner_id) {
            abort(403);
        }
    }
}
