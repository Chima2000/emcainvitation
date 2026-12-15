<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\Guest;

class UpdateGuestRequest extends StoreGuestRequest
{
    public function getRedirectUrl(): string
    {
        $event = $this->route('event');
        $guest = $this->route('guest');

        if (! $event instanceof Event || ! $guest instanceof Guest) {
            return parent::getRedirectUrl();
        }

        return route('events.guests.index', [
            'event' => $event,
            'edit' => $guest->getRouteKey(),
        ]);
    }
}
