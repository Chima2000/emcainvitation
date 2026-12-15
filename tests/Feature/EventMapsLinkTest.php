<?php

use App\Models\Event;
use App\Models\Guest;

test('the guest page offers directions with a location icon when the host gave a maps link', function () {
    $event = Event::factory()->create(['maps_url' => 'https://maps.app.goo.gl/abc123']);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-guest-map', false)
        ->assertSee('fa-location-dot', false)
        ->assertSee('href="https://maps.app.goo.gl/abc123"', false)
        ->assertSee(__('Get directions'));
});

test('the guest page has no directions link when the maps link is left empty', function () {
    $event = Event::factory()->create(['maps_url' => null]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee('data-guest-map', false)
        ->assertDontSee(__('Get directions'));
});

test('coordinates become a map link and unsafe values are never linked', function () {
    $coordinates = Event::factory()->make(['maps_url' => '-3.3869, 36.6830']);
    $unsafe = Event::factory()->make(['maps_url' => 'javascript:alert(1)', 'latitude' => null, 'longitude' => null]);
    $empty = Event::factory()->make(['maps_url' => '  ', 'latitude' => null, 'longitude' => null]);
    $fromColumns = Event::factory()->make([
        'maps_url' => null,
        'latitude' => -6.7924,
        'longitude' => 39.2083,
    ]);

    expect($coordinates->mapsLink())->toBe('https://www.google.com/maps/search/?api=1&query=-3.3869,36.6830')
        ->and($unsafe->mapsLink())->toBeNull()
        ->and($empty->mapsLink())->toBeNull()
        ->and($fromColumns->mapsLink())->toBe('https://www.google.com/maps/search/?api=1&query=-6.7924,39.2083');
});

test('invitation SMS and WhatsApp text include directions when the host gave a maps link', function () {
    $event = Event::factory()->create([
        'maps_url' => 'https://maps.app.goo.gl/abc123',
        'host_name' => 'Amina',
        'title' => 'Garden party',
        'venue' => 'Arusha',
    ]);
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Juma',
        'phone' => '0712555666',
        'serial' => 'EM-123456',
    ]);

    $message = $guest->invitationMessage();

    expect($message)->toContain('https://maps.app.goo.gl/abc123')
        ->and($message)->toContain(__('Directions: :url', ['url' => 'https://maps.app.goo.gl/abc123']))
        ->and($guest->whatsAppUrl())->toContain(rawurlencode('https://maps.app.goo.gl/abc123'));

    $withoutMaps = Guest::factory()->for(
        Event::factory()->create(['maps_url' => null])
    )->create(['phone' => '0712555777']);

    expect($withoutMaps->invitationMessage())->not->toContain('Directions:');
});
