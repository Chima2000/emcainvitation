<?php

use App\Models\Event;
use App\Models\User;

test('event urls use the public id instead of the numeric id', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    expect($event->public_id)->not->toBeEmpty()
        ->and(route('events.show', $event))->toContain('/events/'.$event->public_id)
        ->and(route('events.show', $event))->not->toContain('/events/'.$event->id);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk();

    $this->actingAs($host)
        ->get('/events/'.$event->id)
        ->assertNotFound();
});
