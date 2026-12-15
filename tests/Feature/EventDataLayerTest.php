<?php

use App\EventStatus;
use App\Models\Event;
use App\Models\Guest;
use App\PaymentStatus;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

test('events table exposes payment_status and timezone columns', function () {
    expect(Schema::hasColumns('events', ['payment_status', 'timezone']))->toBeTrue();

    $event = Event::factory()->create();

    expect($event->payment_status)->toBe(PaymentStatus::Unpaid)
        ->and($event->timezone)->toBe('Africa/Dar_es_Salaam')
        ->and($event->status)->toBe(EventStatus::Draft);
});

test('event factory states draft paid published and cancelled work', function () {
    $draft = Event::factory()->draft()->create();
    $paid = Event::factory()->paid()->create();
    $published = Event::factory()->published()->create();
    $cancelled = Event::factory()->cancelled()->create();

    expect($draft->status)->toBe(EventStatus::Draft)
        ->and($paid->fresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($paid->fresh()->hasPackage())->toBeTrue()
        ->and($published->status)->toBe(EventStatus::Published)
        ->and($cancelled->status)->toBe(EventStatus::Cancelled);
});

test('ongoing and completed derivation respect schedule bounds', function () {
    $ongoing = Event::factory()->published()->create([
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
        'event_date' => now()->subHour(),
    ]);

    $finished = Event::factory()->published()->create([
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->subDay(),
        'event_date' => now()->subDays(2),
    ]);

    expect($ongoing->isOngoing())->toBeTrue()
        ->and($ongoing->isCompletedDerived())->toBeFalse()
        ->and($finished->isOngoing())->toBeFalse()
        ->and($finished->isCompletedDerived())->toBeTrue();
});

test('lifecycle command can complete published events that have ended', function () {
    $event = Event::factory()->published()->create([
        'starts_at' => now()->subDays(3),
        'ends_at' => now()->subDay(),
        'event_date' => now()->subDays(3),
    ]);

    Artisan::call('events:lifecycle');

    expect($event->fresh()->status)->toBe(EventStatus::Completed);
});

test('retention command anonymizes guest contact fields after the window', function () {
    config(['events.retention_days' => 90]);

    $event = Event::factory()->create([
        'starts_at' => now()->subDays(120),
        'ends_at' => now()->subDays(100),
        'event_date' => now()->subDays(120),
    ]);
    $guest = Guest::factory()->for($event)->create([
        'phone' => '0712000111',
        'email' => 'guest@example.com',
        'notes' => 'secret',
    ]);

    Artisan::call('events:retain-guest-data');

    $guest->refresh();

    expect($guest->phone)->toBeNull()
        ->and($guest->email)->toBeNull()
        ->and($guest->notes)->toBeNull()
        ->and($guest->name)->not->toBeEmpty();
});
