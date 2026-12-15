<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RecordActivity
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function handle(
        User $user,
        string $action,
        ?Event $event = null,
        array $properties = [],
        ?Model $subject = null,
        ?string $ip = null,
    ): ActivityLog {
        return ActivityLog::query()->create([
            'user_id' => $user->id,
            'event_id' => $event?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip' => $ip ?? request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
