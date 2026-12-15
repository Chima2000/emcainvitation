<?php

namespace App\Support;

use App\EventStatus;
use App\Models\Event;
use Illuminate\Support\Carbon;

final class EventScheduleChangeNotice
{
    /**
     * True when a published event's date/venue (or related place fields) are changing.
     *
     * @param  array<string, mixed>  $incoming
     */
    public static function shouldFlag(Event $event, array $incoming): bool
    {
        if ($event->status !== EventStatus::Published) {
            return false;
        }

        if (array_key_exists('venue', $incoming)
            && self::normalizeString($incoming['venue']) !== self::normalizeString($event->venue)) {
            return true;
        }

        if (array_key_exists('address', $incoming)
            && self::normalizeString($incoming['address'] ?? null) !== self::normalizeString($event->address)) {
            return true;
        }

        if (array_key_exists('maps_url', $incoming)
            && self::normalizeString($incoming['maps_url'] ?? null) !== self::normalizeString($event->maps_url)) {
            return true;
        }

        if (array_key_exists('event_date', $incoming) && $incoming['event_date'] !== null) {
            $next = Carbon::parse($incoming['event_date']);
            $current = $event->event_date;

            if ($current === null || $current->getTimestamp() !== $next->getTimestamp()) {
                return true;
            }
        }

        return false;
    }

    public static function mark(Event $event): void
    {
        $event->forceFill([
            'schedule_change_notice_at' => now(),
        ])->save();
    }

    public static function clear(Event $event): void
    {
        $event->forceFill([
            'schedule_change_notice_at' => null,
        ])->save();
    }

    public static function isActive(Event $event): bool
    {
        return $event->schedule_change_notice_at !== null
            && $event->status === EventStatus::Published;
    }

    private static function normalizeString(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }
}
