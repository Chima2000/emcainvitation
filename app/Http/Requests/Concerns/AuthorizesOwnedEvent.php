<?php

namespace App\Http\Requests\Concerns;

use App\Models\Event;

trait AuthorizesOwnedEvent
{
    public function authorize(): bool
    {
        $event = $this->route('event');
        $user = $this->user();

        if (! $event instanceof Event) {
            return $user?->can('create', Event::class) ?? false;
        }

        abort_unless($user?->can('update', $event) ?? false, 404);

        return true;
    }
}
