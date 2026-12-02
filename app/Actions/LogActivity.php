<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LogActivity
{
    public static function run(User $actor, string $action, Model $target, array $meta = []): void
    {
        ActivityLog::create([
            'actor_id' => $actor->id,
            'actor' => $actor->role,
            'action' => $action,
            'target_type' => $target->getMorphClass(),
            'target_id' => $target->id,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }
}
