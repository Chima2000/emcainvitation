<?php

use App\EventStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('the all events list offers a delete button on each of my events only', function () {
    $host = User::factory()->create();
    $mine = Event::factory()->for($host)->create(['title' => 'My wedding']);
    $other = Event::factory()->create(['title' => 'Someone else party']);

    $this->actingAs($host)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('data-event-delete-form', false)
        ->assertSee(route('events.destroy', $mine), false)
        ->assertDontSee(route('events.destroy', $other), false)
        ->assertSee(__('Delete event'));
});

test('a host can delete their own draft event together with its guests', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->delete(route('events.destroy', $event))
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('status', __('Event deleted.'));

    expect(Event::find($event->id))->toBeNull()
        ->and(Guest::find($guest->id))->toBeNull();
});

test('deleting a published event archives it instead of removing guests', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create(['title' => 'Live wedding']);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee(__('Archive this event?'), false)
        ->assertSee(__('Yes, archive'), false);

    $this->actingAs($host)
        ->delete(route('events.destroy', $event))
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('status', __('Event archived. Invitation links no longer work. Delete it again to remove it for good.'));

    expect($event->fresh()->status)->toBe(EventStatus::Archived)
        ->and(Guest::find($guest->id))->not->toBeNull();

    $this->actingAs($host)
        ->delete(route('events.destroy', $event))
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('status', __('Event deleted.'));

    expect(Event::find($event->id))->toBeNull()
        ->and(Guest::find($guest->id))->toBeNull();
});

test('another host cannot delete my event and anonymous visitors are sent to sign in', function () {
    $event = Event::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('events.destroy', $event))
        ->assertNotFound();

    expect(Event::find($event->id))->not->toBeNull();

    auth()->logout();

    $this->delete(route('events.destroy', $event))->assertRedirect();

    expect(Event::find($event->id))->not->toBeNull();
});
