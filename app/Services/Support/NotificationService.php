<?php

namespace App\Services\Support;

use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\TrawayNotification;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function send(
        User $user,
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?string $actionUrl = null,
    ): void {
        $user->notify(new TrawayNotification($type, $title, $body, $data, $actionUrl));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendToOrganization(
        Organization $organization,
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?string $actionUrl = null,
    ): void {
        $users = User::query()
            ->whereHas('memberships', fn ($query) => $query
                ->where('organization_id', $organization->getKey())
                ->where('status', Membership::STATUS_ACTIVE))
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        Notification::send($users, new TrawayNotification(
            $type,
            $title,
            $body,
            array_merge(['organization_id' => $organization->getKey()], $data),
            $actionUrl,
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendToPlatformStaff(
        string $type,
        string $title,
        string $body,
        array $data = [],
        ?string $actionUrl = null,
    ): void {
        $platform = Organization::query()
            ->where('type', Organization::TYPE_PLATFORM)
            ->where('status', Organization::STATUS_ACTIVE)
            ->first();

        if ($platform !== null) {
            $this->sendToOrganization($platform, $type, $title, $body, $data, $actionUrl);
        }
    }
}
