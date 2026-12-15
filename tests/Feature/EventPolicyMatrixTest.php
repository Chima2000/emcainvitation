<?php

use App\Models\Event;
use App\Models\User;
use App\Policies\EventPolicy;

test('event policy allows the owner and denies another host', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->superAdmin()->create();
    $event = Event::factory()->for($owner)->create();
    $policy = new EventPolicy;

    expect($policy->view($owner, $event))->toBeTrue()
        ->and($policy->update($owner, $event))->toBeTrue()
        ->and($policy->delete($owner, $event))->toBeTrue()
        ->and($policy->checkIn($owner, $event))->toBeTrue()
        ->and($policy->manageBilling($owner, $event))->toBeTrue()
        ->and($policy->view($other, $event))->toBeFalse()
        ->and($policy->update($other, $event))->toBeFalse()
        ->and($policy->delete($other, $event))->toBeFalse()
        ->and($policy->checkIn($other, $event))->toBeFalse()
        ->and($policy->manageBilling($other, $event))->toBeFalse()
        ->and($policy->view($admin, $event))->toBeFalse()
        ->and($policy->update($admin, $event))->toBeFalse();
});

test('lead owners cannot check in or manage billing on their event', function () {
    $lead = User::factory()->lead()->create();
    $event = Event::factory()->for($lead)->create();
    $policy = new EventPolicy;

    expect($policy->view($lead, $event))->toBeTrue()
        ->and($policy->update($lead, $event))->toBeTrue()
        ->and($policy->checkIn($lead, $event))->toBeFalse()
        ->and($policy->manageBilling($lead, $event))->toBeFalse();
});

test('another host cannot open someone else event workspace', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    $this->actingAs($other)
        ->get(route('events.show', $event))
        ->assertNotFound();
});
