<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public function log(User $user, string $module, string $action, string $description, ?Model $subject = null): Activity
    {
        return Activity::create([
            'partner_id' => $user->partner_id,
            'user_id' => $user->id,
            'module' => $module,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
        ]);
    }
}
