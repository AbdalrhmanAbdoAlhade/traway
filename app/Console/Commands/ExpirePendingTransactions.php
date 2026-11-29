<?php

namespace App\Console\Commands;

use App\Models\CheckoutSession;
use App\Services\Booking\BookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingTransactions extends Command
{
    protected $signature = 'bookings:expire {--limit=200 : Maximum bookings per run}';

    protected $description = 'Expire unpaid bookings and abandoned checkout sessions';

    public function handle(BookingService $bookings): int
    {
        $expiredBookings = $bookings->expireDue(max(1, (int) $this->option('limit')));

        $abandonedSessions = 0;

        CheckoutSession::query()
            ->whereIn('status', [CheckoutSession::STATUS_OPEN, CheckoutSession::STATUS_PRICE_CHANGED])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->pluck('id')
            ->each(function (int $id) use (&$abandonedSessions): void {
                DB::transaction(function () use ($id, &$abandonedSessions): void {
                    $session = CheckoutSession::query()->lockForUpdate()->find($id);

                    if ($session === null || ! $session->expires_at?->isPast()) {
                        return;
                    }

                    if (! in_array($session->status, [CheckoutSession::STATUS_OPEN, CheckoutSession::STATUS_PRICE_CHANGED], true)) {
                        return;
                    }

                    $session->forceFill([
                        'status' => CheckoutSession::STATUS_ABANDONED,
                        'abandoned_at' => now(),
                    ])->save();

                    $abandonedSessions++;
                });
            });

        $this->info("Expired bookings: {$expiredBookings}. Abandoned checkout sessions: {$abandonedSessions}.");

        return self::SUCCESS;
    }
}
