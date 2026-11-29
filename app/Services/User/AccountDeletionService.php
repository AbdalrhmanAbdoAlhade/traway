<?php

namespace App\Services\User;

use App\Exceptions\BusinessRuleException;
use App\Models\AccountDeletionRequest;
use App\Models\Booking;
use App\Models\HotelBooking;
use App\Models\Refund;
use App\Models\TourBooking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * DEC-09 account deletion.
 *
 * A request is not a deletion: it waits for a 7-day grace period so the owner
 * can cancel it, and it is refused while the account still has live
 * obligations (an upcoming trip, a visa under review or an open refund).
 * Anonymization keeps financial/audit rows but removes personal data.
 */
class AccountDeletionService
{
    public const GRACE_DAYS = 7;

    public function request(User $user): AccountDeletionRequest
    {
        return DB::transaction(function () use ($user) {
            $existing = AccountDeletionRequest::query()
                ->pending()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $blockedReason = $this->blockReason($user);

            if ($blockedReason !== null) {
                return AccountDeletionRequest::create([
                    'user_id' => $user->getKey(),
                    'status' => AccountDeletionRequest::STATUS_BLOCKED,
                    'requested_at' => now(),
                    'grace_ends_at' => now(),
                    'blocked_reason' => $blockedReason,
                ]);
            }

            return AccountDeletionRequest::create([
                'user_id' => $user->getKey(),
                'status' => AccountDeletionRequest::STATUS_PENDING,
                'requested_at' => now(),
                'grace_ends_at' => now()->addDays(self::GRACE_DAYS),
            ]);
        });
    }

    public function cancel(User $user): AccountDeletionRequest
    {
        return DB::transaction(function () use ($user) {
            $request = AccountDeletionRequest::query()
                ->pending()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($request === null) {
                throw new BusinessRuleException('There is no pending account deletion request.');
            }

            $request->forceFill([
                'status' => AccountDeletionRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ])->save();

            return $request->refresh();
        });
    }

    /**
     * Platform staff may cancel a pending request on the customer's behalf.
     */
    public function cancelRequest(AccountDeletionRequest $request, User $actor): AccountDeletionRequest
    {
        return DB::transaction(function () use ($request, $actor) {
            $locked = AccountDeletionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($locked->status !== AccountDeletionRequest::STATUS_PENDING) {
                throw new BusinessRuleException('Only a pending deletion request can be cancelled.');
            }

            $locked->forceFill([
                'status' => AccountDeletionRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'processed_by' => $actor->getKey(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Anonymize every request whose grace period has ended.
     */
    public function anonymizeDue(int $limit = 100): int
    {
        $ids = AccountDeletionRequest::query()
            ->due()
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->pluck('id');

        $done = 0;

        foreach ($ids as $id) {
            if ($this->anonymize($id)) {
                $done++;
            }
        }

        return $done;
    }

    /**
     * Anonymize one request. Returns false when it is not due or has become
     * blocked by a new obligation; the request then stays for review.
     */
    public function anonymize(int $requestId, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($requestId, $actor) {
            $request = AccountDeletionRequest::query()->lockForUpdate()->find($requestId);

            if ($request === null
                || $request->status !== AccountDeletionRequest::STATUS_PENDING
                || $request->grace_ends_at === null
                || $request->grace_ends_at->isFuture()) {
                return false;
            }

            $user = User::query()->lockForUpdate()->find($request->user_id);

            if ($user === null || $user->isAnonymized()) {
                return false;
            }

            $blockedReason = $this->blockReason($user);

            if ($blockedReason !== null) {
                $request->forceFill([
                    'status' => AccountDeletionRequest::STATUS_BLOCKED,
                    'blocked_reason' => $blockedReason,
                ])->save();

                return false;
            }

            $this->scrub($user);

            $request->forceFill([
                'status' => AccountDeletionRequest::STATUS_ANONYMIZED,
                'completed_at' => now(),
                'processed_by' => $actor?->getKey(),
            ])->save();

            return true;
        });
    }

    /**
     * Null = eligible. Otherwise one of the AccountDeletionRequest::BLOCKED_* reasons.
     */
    public function blockReason(User $user): ?string
    {
        return $this->blockReasons($user)[0]['code'] ?? null;
    }

    /**
     * Every live obligation that prevents deletion, each with a stable code.
     *
     * @return array<int, array{code:string,message:string}>
     */
    public function blockReasons(User $user): array
    {
        $liveBooking = fn ($query) => $query
            ->where('user_id', $user->getKey())
            ->whereIn('status', [Booking::STATUS_PENDING_PAYMENT, Booking::STATUS_CONFIRMED]);

        $upcomingHotel = HotelBooking::query()
            ->whereHas('booking', $liveBooking)
            ->where('check_out', '>=', now()->toDateString())
            ->exists();

        $upcomingTour = TourBooking::query()
            ->whereHas('booking', $liveBooking)
            ->whereHas('slot', fn ($query) => $query->where('starts_at', '>=', now()))
            ->exists();

        $reasons = [];

        if ($upcomingHotel || $upcomingTour) {
            $reasons[] = [
                'code' => AccountDeletionRequest::BLOCKED_UPCOMING_TRIP,
                'message' => 'You have an upcoming trip. Bookings are not cancelled automatically.',
            ];
        }

        if ($user->visaApplications()->inProgress()->exists()) {
            $reasons[] = [
                'code' => AccountDeletionRequest::BLOCKED_VISA_UNDER_REVIEW,
                'message' => 'A visa application is still under review.',
            ];
        }

        $openRefund = Refund::query()
            ->whereHas('booking', fn ($query) => $query->where('user_id', $user->getKey()))
            ->whereIn('status', Refund::ACTIVE_STATUSES)
            ->exists();

        if ($openRefund) {
            $reasons[] = [
                'code' => AccountDeletionRequest::BLOCKED_REFUND_PENDING,
                'message' => 'A refund is still being processed.',
            ];
        }

        return $reasons;
    }

    /**
     * Remove personal data while keeping financial and audit records.
     */
    private function scrub(User $user): void
    {
        $this->deleteFiles($user);

        // Saved travellers and their reusable documents.
        $user->travelers()->forceDelete();
        $user->documents()->delete();
        $user->paymentMethods()->forceDelete();
        $user->favorites()->delete();
        $user->devices()->delete();
        $user->socialAccounts()->delete();
        $user->notifications()->delete();
        $user->termsAcceptances()->delete();
        $user->tokens()->delete();

        // Booking snapshots keep the financial facts but lose contact data.
        $user->bookings()->get()->each(function (Booking $booking): void {
            $booking->forceFill([
                'contact_name' => 'Anonymized',
                'contact_email' => null,
                'contact_phone' => null,
                'metadata' => null,
                'anonymized_at' => now(),
            ])->saveQuietly();

            $booking->hotel?->forceFill(['guest_name' => null])->save();
            $booking->flight?->passengers()->delete();
            $booking->esim?->forceFill(['activation_payload' => null])->save();
        });

        $user->visaApplications()->get()->each(function ($application): void {
            $application->documents()->get()->each(function ($document): void {
                Storage::disk('local')->delete($document->file_path);
                $document->delete();
            });

            $application->forceFill([
                'applicant_name' => 'Anonymized',
                'passport_number' => null,
                'passport_expires_at' => null,
                'nationality' => null,
                'anonymized_at' => now(),
            ])->saveQuietly();
        });

        $user->forceFill([
            'name' => 'Deleted user',
            'first_name' => null,
            'last_name' => null,
            'email' => 'deleted+'.$user->getKey().'@anonymized.invalid',
            'phone' => null,
            'password' => Str::random(40),
            'passport_name' => null,
            'date_of_birth' => null,
            'nationality' => null,
            'avatar' => null,
            'marketing_consent' => false,
            'marketing_consent_at' => null,
            'profile_completed_at' => null,
            'email_verified_at' => null,
            'phone_verified_at' => null,
            'status' => 'banned',
            'anonymized_at' => now(),
        ])->saveQuietly();
    }

    private function deleteFiles(User $user): void
    {
        if ($user->avatar !== null) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->documents()->get()->each(function ($document): void {
            Storage::disk('local')->delete($document->file_path);
        });
    }
}
