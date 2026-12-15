<?php

namespace App\Support;

use App\Models\Event;
use App\Models\EventCategory;

class GuestTicketPresets
{
    public const string Single = 'single';

    public const string Couple = 'couple';

    public const string Group = 'group';

    public const string Wakwe = 'wakwe';

    /**
     * @return list<string>
     */
    public static function keysFor(Event $event): array
    {
        $keys = [self::Single, self::Couple, self::Group];

        if (self::showsWakwe($event)) {
            $keys[] = self::Wakwe;
        }

        return $keys;
    }

    public static function showsWakwe(Event $event): bool
    {
        // Slug allow-list only — legacy menu_group "weddings" also includes birthday/graduation.
        $slug = $event->type instanceof EventCategory ? $event->type->slug : null;

        return in_array($slug, [
            'wedding',
            'muslim_wedding',
            'sendoff',
            'kitchen_party',
            'bridal_shower',
            'bridesmaid',
            'groomsman',
            'rehearsal_dinner',
            'save_the_date',
        ], true);
    }

    public static function label(string $key): string
    {
        return match ($key) {
            self::Single => __('Single'),
            self::Couple => __('Couple'),
            self::Group => __('Group'),
            self::Wakwe => __('Wakwe'),
            default => $key,
        };
    }

    public static function partySizeFor(string $key, ?int $groupSize = null): int
    {
        return match ($key) {
            self::Single => 1,
            self::Couple => 2,
            self::Group, self::Wakwe => max(2, min(30, $groupSize ?? 4)),
            default => 1,
        };
    }

    public static function keyFromPartySize(int $partySize, bool $allowWakwe = false): string
    {
        return match (true) {
            $partySize <= 1 => self::Single,
            $partySize === 2 => self::Couple,
            $allowWakwe => self::Wakwe,
            default => self::Group,
        };
    }
}
