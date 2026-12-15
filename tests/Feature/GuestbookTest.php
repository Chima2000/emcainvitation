<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestWish;
use App\Models\User;
use App\Support\EventModules;

test('a guest can leave a guestbook message when the module is on', function () {
    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Neema']);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-jp-guestbook', false)
        ->assertSee(__('Send message'));

    $this->post(route('invitations.guestbook.store', $guest->token), [
        'body' => 'Congratulations and many blessings.',
    ])->assertRedirect(route('invitations.show', $guest->token));

    expect($event->wishes()->sole()->body)->toBe('Congratulations and many blessings.')
        ->and($event->wishes()->sole()->guest_id)->toBe($guest->id);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('Congratulations and many blessings.')
        ->assertSee('Neema');
});

test('guestbook post is blocked when the module is off', function () {
    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => false]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee('data-jp-guestbook', false);

    $this->post(route('invitations.guestbook.store', $guest->token), [
        'body' => 'Hello hosts',
    ])->assertNotFound();
});

test('host can open and delete guestbook messages and other hosts cannot', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha']);
    $wish = GuestWish::factory()->forGuest($guest)->create([
        'body' => 'Wishing you joy',
    ]);

    $this->actingAs($host)
        ->get(route('events.guestbook.index', $event))
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'guestbook']));

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'modal' => 'guestbook']))
        ->assertOk()
        ->assertSee('id="guest-guestbook-modal"', false)
        ->assertSee('Asha')
        ->assertSee('Wishing you joy');

    $this->actingAs($other)
        ->get(route('events.guestbook.index', $event))
        ->assertNotFound();

    $this->actingAs($host)
        ->delete(route('events.guestbook.destroy', [$event, $wish]))
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'guestbook']));

    expect(GuestWish::query()->whereKey($wish->id)->exists())->toBeFalse();
});

test('guestbook host routes return not found when the module is off', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guestbook' => false]),
    ]);

    $this->actingAs($host)
        ->get(route('events.guestbook.index', $event))
        ->assertNotFound();
});
