<?php

use App\EventStatus;
use App\Models\Event;
use App\Support\EventStatusTransition;

test('valid status transitions are applied', function () {
    $transitions = new EventStatusTransition;
    $event = Event::factory()->create(['status' => EventStatus::Draft]);

    $transitions->apply($event, EventStatus::Published);
    expect($event->status)->toBe(EventStatus::Published);
});

test('legacy pending review can still move to published', function () {
    $transitions = new EventStatusTransition;
    $event = Event::factory()->create(['status' => EventStatus::PendingReview]);

    $transitions->apply($event, EventStatus::Published);
    expect($event->status)->toBe(EventStatus::Published);
});

test('invalid status transitions are rejected', function () {
    $transitions = new EventStatusTransition;
    $event = Event::factory()->create(['status' => EventStatus::Completed]);

    $transitions->apply($event, EventStatus::Draft);
})->throws(InvalidArgumentException::class);

test('archived events cannot transition further', function () {
    $transitions = new EventStatusTransition;
    $event = Event::factory()->create(['status' => EventStatus::Archived]);

    expect($transitions->allowedFrom(EventStatus::Archived))->toBe([]);

    $transitions->apply($event, EventStatus::Draft);
})->throws(InvalidArgumentException::class);
