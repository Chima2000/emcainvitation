<?php

namespace App\Actions;

use App\Contracts\ContentModerator;
use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestWish;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StoreGuestWish
{
    public function __construct(private ContentModerator $moderator) {}

    public function handle(Event $event, Guest $guest, string $body): GuestWish
    {
        $perGuest = max(1, (int) config('events.guestbook_max_wishes_per_guest', 3));
        $perEvent = max(1, (int) config('events.guestbook_max_wishes_per_event', 500));

        if ($guest->wishes()->count() >= $perGuest) {
            throw ValidationException::withMessages([
                'body' => __('You can leave at most :count messages for this event.', ['count' => $perGuest]),
            ]);
        }

        if ($event->wishes()->count() >= $perEvent) {
            throw ValidationException::withMessages([
                'body' => __('The guestbook is full for now.'),
            ]);
        }

        $result = $this->moderator->check(['body' => $body]);

        if (! $result->allowed) {
            throw ValidationException::withMessages([
                'body' => $result->firstMessage(),
            ]);
        }

        return DB::transaction(fn (): GuestWish => GuestWish::query()->create([
            'event_id' => $event->id,
            'guest_id' => $guest->id,
            'body' => $body,
        ]));
    }
}
