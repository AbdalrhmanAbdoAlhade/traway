<?php

namespace App\Policies;

use App\Models\SettlementPeriod;
use App\Models\User;

class SettlementPeriodPolicy extends TenantPolicy
{
    /* ---- Partner side (the organization's own periods) ---- */

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'settlements.view', ['listing' => true]);
    }

    public function view(User $user, SettlementPeriod $period): bool
    {
        return $this->allows($user, 'settlements.view', ['resource' => $period]);
    }

    public function export(User $user): bool
    {
        return $this->allows($user, 'settlements.view', ['listing' => true]);
    }

    /* ---- Platform side (all partners) ---- */

    public function viewAdmin(User $user): bool
    {
        return $this->platform($user, 'platform.finance.view');
    }

    public function exportAdmin(User $user): bool
    {
        return $this->platform($user, 'platform.finance.export');
    }

    public function compute(User $user): bool
    {
        return $this->platform($user, 'platform.finance.settlements.execute');
    }

    public function recompute(User $user, SettlementPeriod $period): bool
    {
        return $this->platform($user, 'platform.finance.settlements.execute');
    }

    public function submit(User $user, SettlementPeriod $period): bool
    {
        return $this->platform($user, 'platform.finance.settlements.execute');
    }

    public function markTransferred(User $user, SettlementPeriod $period): bool
    {
        return $this->platform($user, 'platform.finance.settlements.execute');
    }

    public function markFailed(User $user, SettlementPeriod $period): bool
    {
        return $this->platform($user, 'platform.finance.settlements.execute');
    }

    public function delete(User $user, SettlementPeriod $period): bool
    {
        return false;
    }
}