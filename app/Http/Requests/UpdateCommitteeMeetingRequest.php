<?php

namespace App\Http\Requests;

use App\Models\CommitteeMeeting;
use App\Models\Event;

class UpdateCommitteeMeetingRequest extends StoreCommitteeMeetingRequest
{
    public function getRedirectUrl(): string
    {
        $event = $this->route('event');
        $meeting = $this->route('meeting');

        if (! $event instanceof Event || ! $meeting instanceof CommitteeMeeting) {
            return parent::getRedirectUrl();
        }

        return route('events.committees.index', [
            'event' => $event,
            'meeting' => $meeting->getRouteKey(),
        ]);
    }
}
