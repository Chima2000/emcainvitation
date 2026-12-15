<?php

use App\Actions\CheckInGuest;
use App\MessagePurpose;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\RsvpStatus;
use App\Support\EventAnalytics;
use App\Support\EventEntitlements;
use App\Support\EventModules;

test('dispatch refuses lead hosts via entitlements', function () {
    $lead = User::factory()->lead()->create(['wallet_balance' => 50000]);
    $event = Event::factory()->for($lead)->create();
    Guest::factory()->for($event)->create();

    expect(EventEntitlements::for($event)->canSend(MessagePurpose::Invitation))->toBeFalse();

    $this->actingAs($lead)
        ->post(route('events.invitations.send', $event), ['channel' => 'whatsapp'])
        ->assertRedirect(route('become-host.create'));
});

test('analytics aggregates include rates and attending seats', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create([
        'max_attendance' => 120,
        'meal_preferences_enabled' => true,
    ]);

    Guest::factory()->for($event)->create([
        'rsvp_status' => RsvpStatus::Attending,
        'party_size' => 3,
        'sent_at' => now()->subDay(),
        'opened_at' => now()->subHour(),
        'is_vip' => true,
        'meal_preference' => 'Fish',
    ]);
    Guest::factory()->for($event)->create([
        'rsvp_status' => RsvpStatus::Declined,
        'party_size' => 1,
        'sent_at' => now()->subDay(),
    ]);
    Guest::factory()->for($event)->create([
        'rsvp_status' => RsvpStatus::Attending,
        'party_size' => 2,
        'checked_in_at' => now(),
        'sent_at' => now()->subDay(),
        'opened_at' => now(),
        'meal_preference' => 'Chicken',
    ]);

    $event->loadCount([
        'guests',
        'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
        'guests as declined_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Declined),
        'guests as pending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Pending),
        'guests as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
        'guests as vip_count' => fn ($query) => $query->where('is_vip', true),
        'guests as sent_count' => fn ($query) => $query->whereNotNull('sent_at'),
        'guests as opened_count' => fn ($query) => $query->whereNotNull('opened_at'),
        'guests as meals_answered_count' => fn ($query) => $query
            ->whereNotNull('meal_preference')
            ->where('meal_preference', '!=', ''),
    ]);

    $analytics = EventAnalytics::for($event, 5);

    expect($analytics->invited)->toBe(3)
        ->and($analytics->sent)->toBe(3)
        ->and($analytics->opened)->toBe(2)
        ->and($analytics->attending)->toBe(2)
        ->and($analytics->declined)->toBe(1)
        ->and($analytics->checkedIn)->toBe(1)
        ->and($analytics->vip)->toBe(1)
        ->and($analytics->headcount)->toBe(5)
        ->and($analytics->openRate)->toBe(67)
        ->and($analytics->rsvpRate)->toBe(100)
        ->and($analytics->checkInRate)->toBe(50)
        ->and($analytics->maxAttendance)->toBe(120)
        ->and($analytics->mealsAnswered)->toBe(2)
        ->and($analytics->capacityLabel())->toBe('5 / 120')
        ->and($analytics->capacityPercent())->toBe(4);

    $chart = $analytics->chart();

    expect($chart['replies']['data'])->toBe([2, 1, 0])
        ->and($chart['checkIn']['percent'])->toBe(50)
        ->and($chart['funnel']['series'][0]['data'])->toBe([3, 3, 2, 2, 1])
        ->and($chart['capacity']['percent'])->toBe(4);

    $this->actingAs($host)
        ->get(route('events.analytics', $event))
        ->assertOk()
        ->assertSee(__('Guest replies'))
        ->assertSee(__('Door check-in'))
        ->assertSee(__('Capacity'))
        ->assertSee(__('Guest funnel'))
        ->assertSee(__('Open rate'))
        ->assertSee(__('Meal replies'))
        ->assertSee(__('VIP'))
        ->assertSee('data-emca-chart="capacity"', false)
        ->assertSee('data-emca-style="compact"', false)
        ->assertSee('5 / 120', false)
        ->assertDontSee(__('Breakdown'))
        ->assertDontSee(__('Attending seats'))
        ->assertSee('67%')
        ->assertSee('50%');
});

test('check-in is idempotent under lock and rejects bare guest ids', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['check_in' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha Mushi']);

    $first = app(CheckInGuest::class)->handle($guest);
    $second = app(CheckInGuest::class)->handle($guest->fresh());

    expect($first['checkedIn'])->toBeTrue()
        ->and($second['checkedIn'])->toBeFalse()
        ->and($guest->fresh()->checked_in_at)->not->toBeNull()
        ->and($event->guestMatchingCode((string) $guest->id))->toBeNull();

    $this->actingAs($host)
        ->post(route('events.check-ins.store', $event), [
            'code' => (string) $guest->id,
        ])
        ->assertRedirect(route('events.door', $event))
        ->assertSessionHas('check_in', 'denied');
});

test('invitation QR encodes the opaque guest token url not the guest id', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create();
    $guest = Guest::factory()->for($event)->create();

    $invitationUrl = route('invitations.show', $guest->token);

    expect($invitationUrl)->toContain($guest->token)
        ->and($invitationUrl)->not->toContain('/'.$guest->id)
        ->and(strlen($guest->token))->toBeGreaterThanOrEqual(32);

    $this->actingAs($host)
        ->get($invitationUrl)
        ->assertOk()
        ->assertSee('data-qr="'.$invitationUrl.'"', false)
        ->assertDontSee('data-qr="'.$guest->id.'"', false);
});

test('another host cannot check in guests on a foreign event', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($owner)->create([
        'enabled_modules' => EventModules::normalize(['check_in' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['serial' => 'EM-555666']);

    $this->actingAs($other)
        ->post(route('events.check-ins.store', $event), [
            'code' => 'EM-555666',
        ])
        ->assertNotFound();

    expect($guest->refresh()->checked_in_at)->toBeNull();
});
