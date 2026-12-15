<?php

namespace App\Support;

use App\EventStatus;
use App\Models\Event;
use InvalidArgumentException;

class EventStatusTransition
{
    /**
     * @return list<EventStatus>
     */
    public function allowedFrom(EventStatus $from): array
    {
        return match ($from) {
            EventStatus::Draft => [
                EventStatus::PendingPayment,
                EventStatus::PendingReview,
                EventStatus::Published,
                EventStatus::Cancelled,
                EventStatus::Archived,
            ],
            EventStatus::PendingPayment => [
                EventStatus::Draft,
                EventStatus::PendingReview,
                EventStatus::Published,
                EventStatus::Cancelled,
                EventStatus::Archived,
            ],
            EventStatus::PendingReview => [
                EventStatus::Draft,
                EventStatus::Published,
                EventStatus::Cancelled,
                EventStatus::Archived,
            ],
            EventStatus::Published => [
                EventStatus::Completed,
                EventStatus::Cancelled,
                EventStatus::Archived,
            ],
            EventStatus::Completed => [
                EventStatus::Archived,
            ],
            EventStatus::Cancelled => [
                EventStatus::Draft,
                EventStatus::Archived,
            ],
            EventStatus::Archived => [],
        };
    }

    public function assertCanTransition(EventStatus $from, EventStatus $to): void
    {
        if ($from === $to) {
            return;
        }

        if (! in_array($to, $this->allowedFrom($from), true)) {
            throw new InvalidArgumentException(
                "Cannot transition event from {$from->value} to {$to->value}."
            );
        }
    }

    public function apply(Event $event, EventStatus $to): Event
    {
        $from = $event->status ?? EventStatus::Draft;
        $this->assertCanTransition($from, $to);
        $event->status = $to;

        return $event;
    }
}
