<?php

namespace App\Support;

use App\Models\Event;

class EventPledgeGate
{
    /**
     * Invitation cards stay withheld until a pledge is Received.
     */
    public static function requiresPaidPledge(Event $event): bool
    {
        if ($event->moduleEnabled('pledges')) {
            return true;
        }

        $type = $event->type;

        return $type !== null && $type->slug === 'contribution';
    }
}
