<?php

use App\Models\Event;
use App\Models\GiftRegistryItem;
use App\Models\Guest;
use App\Models\User;
use App\Support\EventModules;

test('guest and contact routes use opaque public ids instead of numeric ids', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => array_merge(EventModules::defaults(), [
            'gift_registry' => true,
        ]),
    ]);
    $guest = Guest::factory()->for($event)->create();
    $contact = $host->contacts()->create([
        'name' => 'Opaque Contact',
        'phone' => '0711999888',
    ]);
    $item = GiftRegistryItem::factory()->for($event)->create();

    expect($guest->public_id)->not->toBeNull()
        ->and($guest->public_id)->not->toMatch('/^\d+$/')
        ->and($contact->public_id)->not->toBeNull()
        ->and($item->public_id)->not->toBeNull();

    $guestUrl = route('events.guests.update', [$event, $guest], absolute: false);
    $contactUrl = route('contacts.destroy', $contact, absolute: false);
    $claimUrl = route('invitations.gift-registry.claim', [
        'token' => $guest->token,
        'item' => $item,
    ], absolute: false);
    $editUrl = route('events.guests.index', [
        'event' => $event,
        'edit' => $guest->getRouteKey(),
    ], absolute: false);

    expect($guestUrl)->toContain($guest->public_id)
        ->and($guestUrl)->not->toContain('/guests/'.$guest->id)
        ->and($contactUrl)->toContain($contact->public_id)
        ->and($contactUrl)->not->toContain('/contacts/'.$contact->id)
        ->and($claimUrl)->toContain($item->public_id)
        ->and($editUrl)->toContain('edit='.$guest->public_id)
        ->and($editUrl)->not->toContain('edit='.$guest->id);

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'edit' => $guest->public_id]))
        ->assertOk()
        ->assertSee('id="guest-edit-modal"', false)
        ->assertSee('data-emca-open="1"', false);

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'edit' => $guest->id]))
        ->assertOk()
        ->assertDontSee('data-emca-open="1"', false);
});

test('admin user show urls use public id', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create();

    $url = route('admin.users.show', $host, absolute: false);

    expect($url)->toContain($host->public_id)
        ->and($url)->not->toContain('/users/'.$host->id);

    $this->actingAs($admin)
        ->get(route('admin.users.show', $host))
        ->assertOk();
});

test('admin event list renders host links with eager-loaded public ids', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($admin)
        ->get(route('admin.events.index'))
        ->assertOk()
        ->assertSee(route('admin.users.show', $host), false);

    expect($event->user->public_id)->toBe($host->public_id);
});

test('admin user urls still generate when a partial select omits public id', function () {
    $host = User::factory()->create();
    $partial = User::query()->select(['id', 'name', 'phone'])->findOrFail($host->id);

    expect($partial->getAttributes())->not->toHaveKey('public_id')
        ->and(route('admin.users.show', $partial, absolute: false))->toContain($host->public_id)
        ->and(route('admin.users.show', $partial, absolute: false))->not->toContain('/users/'.$host->id);
});

test('event urls still generate when a partial select omits public id', function () {
    $event = Event::factory()->create();
    $partial = Event::query()->select(['id', 'title'])->findOrFail($event->id);

    expect($partial->getAttributes())->not->toHaveKey('public_id')
        ->and(route('admin.events.show', $partial, absolute: false))->toContain($event->public_id)
        ->and(route('admin.events.show', $partial, absolute: false))->not->toContain('/events/'.$event->id);
});
