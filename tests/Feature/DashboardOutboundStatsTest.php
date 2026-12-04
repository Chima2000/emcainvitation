<?php

use App\MessageStatus;
use App\Models\Event;
use App\Models\OutboundMessage;
use App\Models\User;

test('the dashboard includes outbound message totals for the host', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Event::factory()->for(User::factory())->create();

    OutboundMessage::factory()->for($event)->create([
        'status' => MessageStatus::Delivered,
        'cost' => 1300,
        'covered_by_package' => false,
    ]);
    OutboundMessage::factory()->for($event)->queuedSms()->create([
        'cost' => 200,
    ]);
    OutboundMessage::factory()->for($event)->create([
        'status' => MessageStatus::Failed,
        'cost' => 0,
    ]);
    OutboundMessage::factory()->for(Event::factory())->create([
        'status' => MessageStatus::Delivered,
        'cost' => 9999,
    ]);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('Messages prepared'))
        ->assertSee(__('Outbound messages'))
        ->assertSee(__('Open message report'))
        ->assertViewHas('stats', fn (array $stats): bool => $stats['messages'] === 3
            && $stats['messages_delivered'] === 1
            && $stats['messages_queued'] === 1
            && $stats['messages_failed'] === 1
            && $stats['messages_charged'] === 1500);
});

test('the dashboard hides the outbound strip when the host has not prepared messages', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('Messages prepared'))
        ->assertDontSee(__('Open message report'))
        ->assertViewHas('stats', fn (array $stats): bool => $stats['messages'] === 0);
});
