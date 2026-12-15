<?php

use App\MessagePurpose;
use App\Models\Event;
use App\Models\User;
use App\PaymentStatus;
use App\Support\EventEntitlements;

test('leads cannot send outbound messages', function () {
    $lead = User::factory()->lead()->create();
    $event = Event::factory()->for($lead)->create();

    $entitlements = EventEntitlements::for($event);

    expect($entitlements->canSend(MessagePurpose::Invitation))->toBeFalse()
        ->and($entitlements->guestLimit())->toBe(Event::TrialGuestLimit);
});

test('full hosts can pay-as-you-go send without a package', function () {
    $event = Event::factory()->create();

    $entitlements = EventEntitlements::for($event);

    expect($entitlements->hasPaidPackage())->toBeFalse()
        ->and($entitlements->paymentIsPaid())->toBeFalse()
        ->and($entitlements->canSend(MessagePurpose::Invitation))->toBeTrue()
        ->and($entitlements->guestLimit())->toBe((int) config('events.draft_guest_cap'));
});

test('paid package snapshot drives send allowance and guest limit', function () {
    $event = Event::factory()->paid()->create();

    $entitlements = EventEntitlements::for($event->fresh());

    expect($entitlements->hasPaidPackage())->toBeTrue()
        ->and($entitlements->paymentIsPaid())->toBeTrue()
        ->and($entitlements->guestLimit())->toBe(100)
        ->and($entitlements->canSend(MessagePurpose::Invitation))->toBeTrue()
        ->and($entitlements->reminderRounds())->toBe(1);
});

test('lead events use the trial guest limit', function () {
    $lead = User::factory()->lead()->create();
    $event = Event::factory()->for($lead)->create();

    expect(EventEntitlements::for($event)->guestLimit())->toBe(Event::TrialGuestLimit);
});

test('payment_status is not mass assignable from fillable attributes', function () {
    $event = Event::factory()->create();

    $event->fill(['payment_status' => PaymentStatus::Paid->value]);

    expect($event->payment_status)->toBe(PaymentStatus::Unpaid);

    $event->forceFill(['payment_status' => PaymentStatus::Paid])->save();

    expect($event->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});
