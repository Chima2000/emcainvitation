<?php

use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\User;

test('host event create writes an activity log visible to admin', function () {
    $host = User::factory()->create();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Family picnic',
            'type' => 'other',
            'intent' => 'draft',
            'host_name' => $host->name,
            'venue' => 'Park',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    $event = Event::query()->sole();

    expect(ActivityLog::query()->where('event_id', $event->id)->where('action', 'event.created')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('admin.events.show', $event))
        ->assertOk()
        ->assertSee(__('Activity'))
        ->assertSee(__('labels.activity_actions.event.created'));

    $this->actingAs($admin)
        ->get(route('admin.users.show', $host))
        ->assertOk()
        ->assertSee(__('Recent activity'))
        ->assertSee(__('labels.activity_actions.event.created'));
});

test('another host cannot open activity through someone else event admin page', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    $this->actingAs($other)
        ->get(route('admin.events.show', $event))
        ->assertForbidden();
});
