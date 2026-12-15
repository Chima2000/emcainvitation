<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\RsvpStatus;
use Illuminate\Pagination\LengthAwarePaginator;

test('the guests page paginates long lists and keeps filters', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    foreach (range(1, 16) as $n) {
        Guest::factory()->for($event)->create([
            'name' => 'Guest '.$n,
            'created_at' => now()->subMinutes($n),
        ]);
    }

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertDontSee(__('Show guests'))
        ->assertViewHas('guests', function (LengthAwarePaginator $guests): bool {
            return $guests->count() === 15
                && $guests->total() === 16
                && $guests->first()?->name === 'Guest 1';
        });

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'page' => 2]))
        ->assertOk()
        ->assertViewHas('guests', function (LengthAwarePaginator $guests): bool {
            return $guests->count() === 1
                && $guests->first()?->name === 'Guest 16';
        });
});

test('rsvp filter on the guests page shows only matching replies', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Guest::factory()->for($event)->create([
        'name' => 'Waiting Asha',
        'rsvp_status' => RsvpStatus::Pending,
    ]);
    Guest::factory()->for($event)->attending()->create(['name' => 'Yes Neema']);

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'rsvp' => 'attending']))
        ->assertOk()
        ->assertViewHas('rsvpFilter', 'attending')
        ->assertViewHas('guests', function (LengthAwarePaginator $guests): bool {
            return $guests->count() === 1
                && $guests->first()?->name === 'Yes Neema';
        });
});
