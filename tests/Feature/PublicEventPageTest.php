<?php

use App\EventStatus;
use App\Models\Event;
use App\Models\Guest;

test('the invitation page shows countdown schedule about where and dress details', function () {
    $starts = now('Africa/Dar_es_Salaam')->addDays(10)->setTime(15, 0);
    $ends = $starts->copy()->addHours(5);

    $event = Event::factory()->create([
        'status' => EventStatus::Published,
        'timezone' => 'Africa/Dar_es_Salaam',
        'starts_at' => $starts,
        'ends_at' => $ends,
        'event_date' => $starts,
        'description' => 'A garden gathering for friends and family.',
        'venue' => 'Sea Cliff Gardens',
        'address' => 'Msasani Peninsula',
        'maps_url' => 'https://maps.app.goo.gl/demo',
        'dress_code' => 'Bright colours',
        'dress_code_colors' => ['#940000', '#f5e6d3'],
        'type' => 'birthday',
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Neema Ally']);

    $this->withSession(['locale' => 'en'])
        ->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-jp-countdown', false)
        ->assertSee('data-jp-schedule', false)
        ->assertSee('data-jp-about', false)
        ->assertSee('data-jp-where', false)
        ->assertSee('data-jp-dress', false)
        ->assertSee(__('Countdown'))
        ->assertSee(__('When'))
        ->assertSee(__('About this event'))
        ->assertSee('A garden gathering for friends and family.')
        ->assertSee('Sea Cliff Gardens')
        ->assertSee('Msasani Peninsula')
        ->assertSee(__('Get directions'))
        ->assertSee(__('What to wear'))
        ->assertSee('Bright colours')
        ->assertSee('Africa/Dar_es_Salaam')
        ->assertSee($event->fresh()->formatSchedule($starts));
});

test('invitation times use the event timezone not the app default', function () {
    config(['app.timezone' => 'UTC']);

    $starts = now('UTC')->addWeek()->setTime(12, 0);

    $event = Event::factory()->create([
        'status' => EventStatus::Published,
        'timezone' => 'Africa/Nairobi',
        'starts_at' => $starts,
        'event_date' => $starts,
        'venue' => 'Nairobi Club',
    ]);
    $guest = Guest::factory()->for($event)->create();

    $html = $this->withSession(['locale' => 'en'])
        ->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->getContent();

    expect($event->fresh()->timezone)->toBe('Africa/Nairobi')
        ->and($html)->toContain('Africa/Nairobi')
        ->and($html)->toContain($event->fresh()->formatSchedule());
});
