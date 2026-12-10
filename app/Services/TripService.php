<?php

namespace App\Services;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TripService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function list(User $user, array $filters): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Trip::query()
            ->where('partner_id', $user->partner_id)
            ->with(['images' => fn ($q) => $q->where('is_cover', true), 'departures'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
          ->when($filters['q'] ?? null, function ($query, $search) {
    $query->where(function ($q) use ($search) {
        $q->where('name_ar', 'like', "%{$search}%")
            ->orWhere('name_en', 'like', "%{$search}%")
            ->orWhere('destination_ar', 'like', "%{$search}%")
            ->orWhere('destination_en', 'like', "%{$search}%");
    });
})
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

  		private function normalizeBilingualData(array $data): array
{
    $fields = [
        'name',
        'destination',
        'description',
        'meeting_time',
    ];

    foreach ($fields as $field) {
        $arKey = "{$field}_ar";
        $enKey = "{$field}_en";

        $hasLegacy = array_key_exists($field, $data);
        $hasArabic = array_key_exists($arKey, $data);

        if ($hasLegacy || $hasArabic) {
            $arabic = $hasArabic
                ? $data[$arKey]
                : $data[$field];

            // الأعمدة الثنائية
            $data[$arKey] = $arabic;

            // العمود القديم مطلوب للتوافق
            $data[$field] = $arabic;
        }
    }

    return $data;
}
  
    public function statusCounts(User $user): array
    {
        return Trip::query()
            ->where('partner_id', $user->partner_id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();
    }

    public function create(User $user, array $data): Trip
{
    $data = $this->normalizeBilingualData($data);

    $trip = DB::transaction(function () use ($user, $data) {
        $trip = Trip::create([
            'partner_id' => $user->partner_id,
            ...collect($data)->except([
                'images',
                'departures',
                'itineraries',
            ])->all(),
            'status' => TripStatus::Draft,
        ]);

        $this->syncImages($trip, $data['images'] ?? []);
        $this->syncDepartures($trip, $data['departures'] ?? []);
        $this->syncItineraries($trip, $data['itineraries'] ?? []);

        return $trip;
    });

    $this->activityLogger->log(
        $user,
        'trips',
        'created',
        "أنشأ رحلة «{$trip->name}»",
        $trip
    );

    return $trip->load(['images', 'departures', 'itineraries']);
}

    public function update(User $user, Trip $trip, array $data): Trip
{
    $this->ensureSamePartner($user, $trip);

    $data = $this->normalizeBilingualData($data);

    DB::transaction(function () use ($trip, $data) {
        $trip->update(
            collect($data)->except([
                'images',
                'departures',
                'itineraries',
            ])->all()
        );

        if (array_key_exists('images', $data)) {
            $this->syncImages($trip, $data['images']);
        }

        if (array_key_exists('departures', $data)) {
            $this->syncDepartures($trip, $data['departures']);
        }

        if (array_key_exists('itineraries', $data)) {
            $this->syncItineraries($trip, $data['itineraries']);
        }
    });

    $this->activityLogger->log(
        $user,
        'trips',
        'updated',
        "حدّث رحلة «{$trip->name}»",
        $trip
    );

    return $trip->fresh(['images', 'departures', 'itineraries']);
}
    /** draft -> pending_review -> published | archived | ended */
    public function changeStatus(User $user, Trip $trip, TripStatus $status): Trip
    {
        $this->ensureSamePartner($user, $trip);

        $allowed = [
            TripStatus::Draft->value => [TripStatus::PendingReview->value],
            TripStatus::PendingReview->value => [TripStatus::Published->value, TripStatus::Draft->value],
            TripStatus::Published->value => [TripStatus::Archived->value, TripStatus::Ended->value],
            TripStatus::Archived->value => [TripStatus::Published->value],
        ];

        if (! in_array($status->value, $allowed[$trip->status->value] ?? [], true)) {
            throw ValidationException::withMessages(['status' => __('messages.invalid_status_transition')]);
        }

        $trip->update(['status' => $status, 'published_at' => $status === TripStatus::Published ? now() : $trip->published_at]);

        $this->activityLogger->log($user, 'trips', 'status_changed', "غيّر حالة «{$trip->name}» إلى {$status->label()}", $trip);

        return $trip->fresh();
    }

    public function delete(User $user, Trip $trip): void
    {
        $this->ensureSamePartner($user, $trip);

        $trip->delete();
        $this->activityLogger->log($user, 'trips', 'deleted', "حذف رحلة «{$trip->name}»", $trip);
    }

    private function syncImages(Trip $trip, array $files): void
    {
        $trip->images()->delete();

        foreach (array_values($files) as $i => $file) {
            /** @var UploadedFile $file */
            $trip->images()->create([
                'path' => $file->store("trips/{$trip->id}", 'public'),
                'is_cover' => $i === 0,
                'sort_order' => $i,
            ]);
        }
    }

    private function syncDepartures(Trip $trip, array $rows): void
    {
        $trip->departures()->delete();
        foreach ($rows as $row) {
            $trip->departures()->create($row);
        }
    }

    private function syncItineraries(Trip $trip, array $rows): void
    {
        $trip->itineraries()->delete();
        foreach ($rows as $i => $row) {
            $trip->itineraries()->create([...$row, 'sort_order' => $row['sort_order'] ?? $i]);
        }
    }

    private function ensureSamePartner(User $user, Trip $trip): void
    {
        if ($trip->partner_id !== $user->partner_id) {
            abort(403);
        }
    }
}
