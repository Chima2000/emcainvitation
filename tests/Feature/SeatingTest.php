<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Support\EventModules;
use App\Support\GuestTicketPresets;

test('host can open seating assign rename and print when the module is on', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'type' => 'birthday',
        'enabled_modules' => EventModules::normalize(['seating' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Asha Mushi',
        'party_size' => 2,
        'table_name' => null,
    ]);

    $this->actingAs($host)
        ->get(route('events.seating.index', $event))
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'seating']));

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'modal' => 'seating']))
        ->assertOk()
        ->assertSee('id="guest-seating-modal"', false)
        ->assertSee(__('Unassigned'))
        ->assertSee('Asha Mushi');

    $this->actingAs($host)
        ->from(route('events.guests.index', ['event' => $event, 'modal' => 'seating']))
        ->put(route('events.seating.assign', [$event, $guest]), [
            'table_name' => 'Table 1',
        ])
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'seating']));

    expect($guest->fresh()->table_name)->toBe('Table 1');

    $this->actingAs($host)
        ->from(route('events.guests.index', ['event' => $event, 'modal' => 'seating']))
        ->post(route('events.seating.rename', $event), [
            'from' => 'Table 1',
            'to' => 'Family',
        ])
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'seating']));

    expect($guest->fresh()->table_name)->toBe('Family');

    $this->actingAs($host)
        ->get(route('events.seating.print', $event))
        ->assertOk()
        ->assertSee('Family')
        ->assertSee('Asha Mushi');
});

test('other hosts cannot open seating or move guests', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['seating' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['table_name' => null]);

    $this->actingAs($other)->get(route('events.seating.index', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.seating.print', $event))->assertNotFound();
    $this->actingAs($other)
        ->put(route('events.seating.assign', [$event, $guest]), ['table_name' => 'A'])
        ->assertNotFound();
    $this->actingAs($other)
        ->post(route('events.seating.rename', $event), ['from' => 'A', 'to' => 'B'])
        ->assertNotFound();
});

test('seating routes return not found when the module is off', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['seating' => false]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)->get(route('events.seating.index', $event))->assertNotFound();
    $this->actingAs($host)->get(route('events.seating.print', $event))->assertNotFound();
    $this->actingAs($host)
        ->put(route('events.seating.assign', [$event, $guest]), ['table_name' => 'A'])
        ->assertNotFound();
});

test('guest forms accept headcount presets and reject wakwe on non-wedding events', function () {
    $host = User::factory()->create();
    $birthday = Event::factory()->for($host)->create(['type' => 'birthday']);
    $wedding = Event::factory()->for($host)->create(['type' => 'wedding']);

    $this->actingAs($host)
        ->from(route('events.guests.index', $birthday))
        ->post(route('events.guests.store', $birthday), [
            'name' => 'Birthday Guest',
            'ticket_preset' => GuestTicketPresets::Couple,
            'party_size' => 1,
            'rsvp_status' => 'pending',
        ])
        ->assertRedirect();

    expect($birthday->guests()->where('name', 'Birthday Guest')->value('party_size'))->toBe(2);

    $this->actingAs($host)
        ->from(route('events.guests.index', $birthday))
        ->post(route('events.guests.store', $birthday), [
            'name' => 'Invalid Wakwe',
            'ticket_preset' => GuestTicketPresets::Wakwe,
            'party_size' => 5,
            'rsvp_status' => 'pending',
        ])
        ->assertRedirect(route('events.guests.index', ['event' => $birthday, 'modal' => 'add']))
        ->assertSessionHasErrors('ticket_preset');

    $this->actingAs($host)
        ->get(route('events.guests.index', $birthday))
        ->assertOk()
        ->assertDontSee('id="guest-add-ticket-wakwe"', false);

    $this->actingAs($host)
        ->get(route('events.guests.index', $wedding))
        ->assertOk()
        ->assertSee('id="guest-add-ticket-wakwe"', false);

    $this->actingAs($host)
        ->from(route('events.guests.index', $wedding))
        ->post(route('events.guests.store', $wedding), [
            'name' => 'Wedding Party',
            'ticket_preset' => GuestTicketPresets::Wakwe,
            'party_size' => 6,
            'rsvp_status' => 'pending',
        ])
        ->assertRedirect();

    expect($wedding->guests()->where('name', 'Wedding Party')->value('party_size'))->toBe(6);

    expect(GuestTicketPresets::showsWakwe($wedding))->toBeTrue()
        ->and(GuestTicketPresets::showsWakwe($birthday))->toBeFalse();
});
