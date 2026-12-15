<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;

trait ReturnsToGuestsModal
{
    protected function backToGuestsModal(Event $event, string $modal, string $flashKey, string $message): RedirectResponse
    {
        return to_route('events.guests.index', [
            'event' => $event,
            'modal' => $modal,
        ])->with($flashKey, $message);
    }

    protected function redirectGuestsModal(Event $event, string $modal): RedirectResponse
    {
        return to_route('events.guests.index', [
            'event' => $event,
            'modal' => $modal,
        ]);
    }
}
