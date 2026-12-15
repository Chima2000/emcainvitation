<?php

namespace App\Support;

class EventModules
{
    /**
     * Optional event workspace sections a host can turn on or off.
     * Guests stay available on every event.
     *
     * @var list<string>
     */
    public const array Optional = [
        'check_in',
        'committees',
        'messages',
        'pledges',
        'budget',
        'seating',
        'guest_gala',
        'guestbook',
        'gift_registry',
        'tasks',
        'vendors',
    ];

    /**
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        return array_fill_keys(self::Optional, true);
    }

    /**
     * @param  array<string, mixed>|null  $modules
     * @return array<string, bool>
     */
    public static function normalize(?array $modules): array
    {
        $normalized = self::defaults();

        if ($modules === null) {
            return $normalized;
        }

        foreach (self::Optional as $key) {
            if (array_key_exists($key, $modules)) {
                $normalized[$key] = filter_var($modules[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $normalized;
    }

    /**
     * Unchecked switches are absent from the request, so missing keys mean off.
     *
     * @param  array<string, mixed>|null  $modules
     * @return array<string, bool>
     */
    public static function fromRequest(?array $modules): array
    {
        if ($modules === null) {
            return self::defaults();
        }

        $normalized = array_fill_keys(self::Optional, false);

        foreach (self::Optional as $key) {
            $normalized[$key] = filter_var($modules[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>|null  $modules
     */
    public static function enabled(?array $modules, string $key): bool
    {
        if ($key === 'guests') {
            return true;
        }

        return self::normalize($modules)[$key] ?? false;
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'check_in' => __('Door check-in'),
            'committees' => __('Committees'),
            'messages' => __('Messages'),
            'pledges' => __('Pledges'),
            'budget' => __('Budget'),
            'seating' => __('Seating'),
            'guest_gala' => __('Guest Gala'),
            'guestbook' => __('Guestbook'),
            'gift_registry' => __('Gift registry'),
            'tasks' => __('Tasks'),
            'vendors' => __('Vendors'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function descriptions(): array
    {
        return [
            'check_in' => __('Scan cards at the door.'),
            'committees' => __('Organise helpers into committees.'),
            'messages' => __('Prepare invitations, reminders, and thank-yous.'),
            'pledges' => __('Track gifts and contributions.'),
            'budget' => __('Plan income and event costs.'),
            'seating' => __('Place guests at tables for any event.'),
            'guest_gala' => __('Collect guest photos in one gallery.'),
            'guestbook' => __('Collect well wishes from guests.'),
            'gift_registry' => __('List gifts guests can reserve.'),
            'tasks' => __('Keep a shared to-do list.'),
            'vendors' => __('Store supplier contacts.'),
        ];
    }
}
