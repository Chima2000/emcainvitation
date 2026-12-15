<?php

use App\Models\Event;
use App\Models\GiftRegistryItem;
use App\Models\Guest;
use App\Models\User;
use App\Support\EventModules;

test('host can manage gift registry items and guests can reserve', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['gift_registry' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->post(route('events.gift-registry.store', $event), [
            'title' => 'Kitchen set',
            'description' => 'Any colour',
            'quantity' => 2,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'gift-registry']));

    $item = $event->giftRegistryItems()->sole();
    expect($item->title)->toBe('Kitchen set');

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-jp-gift-registry', false)
        ->assertSee('Kitchen set')
        ->assertSee(__('Reserve'));

    $this->post(route('invitations.gift-registry.claim', [$guest->token, $item]))
        ->assertRedirect(route('invitations.show', $guest->token));

    expect($item->fresh()->claimedCount())->toBe(1);

    $this->post(route('invitations.gift-registry.claim', [$guest->token, $item]))
        ->assertRedirect()
        ->assertSessionHasErrors('item');
});

test('gift registry host page is forbidden to other hosts and when module is off', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['gift_registry' => true]),
    ]);
    GiftRegistryItem::factory()->create(['event_id' => $event->id, 'title' => 'Blender']);

    $this->actingAs($host)
        ->get(route('events.gift-registry.index', $event))
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'gift-registry']));

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'modal' => 'gift-registry']))
        ->assertOk()
        ->assertSee('id="guest-gift-registry-modal"', false)
        ->assertSee('Blender');

    $this->actingAs($other)
        ->get(route('events.gift-registry.index', $event))
        ->assertNotFound();

    $off = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['gift_registry' => false]),
    ]);

    $this->actingAs($host)
        ->get(route('events.gift-registry.index', $off))
        ->assertNotFound();
});

test('claim is blocked when gift registry module is off', function () {
    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['gift_registry' => false]),
    ]);
    $guest = Guest::factory()->for($event)->create();
    $item = GiftRegistryItem::factory()->create(['event_id' => $event->id]);

    $this->post(route('invitations.gift-registry.claim', [$guest->token, $item]))
        ->assertNotFound();
});
