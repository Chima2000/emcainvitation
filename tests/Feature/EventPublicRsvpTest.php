<?php

use App\EventStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\RsvpStatus;

test('cancelled and archived invitation tokens return a uniform 404', function () {
    foreach ([EventStatus::Cancelled, EventStatus::Archived, EventStatus::PendingPayment] as $status) {
        $event = Event::factory()->create(['status' => $status]);
        $guest = Guest::factory()->for($event)->create();

        $this->get(route('invitations.show', $guest->token))->assertNotFound();

        $this->post(route('invitations.rsvp', $guest->token), [
            'rsvp_status' => RsvpStatus::Attending->value,
            'party_size' => 1,
        ])->assertNotFound();
    }
});

test('draft invitations can be previewed but rsvp stays closed until published', function () {
    $event = Event::factory()->create(['status' => EventStatus::Draft]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee(__('RSVP is closed for this event.'));

    $this->post(route('invitations.rsvp', $guest->token), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'party_size' => 1,
    ])->assertRedirect()->assertSessionHasErrors('rsvp_status');

    expect($guest->fresh()->rsvp_status)->toBe(RsvpStatus::Pending);
});

test('published invitations accept rsvp meal preference and reject filled honeypot writes', function () {
    $event = Event::factory()->published()->create([
        'meal_preferences_enabled' => true,
        'allow_plus_ones' => true,
    ]);
    $guest = Guest::factory()->for($event)->create(['rsvp_status' => RsvpStatus::Pending]);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee(__('Meal preference'))
        ->assertSee('name="website"', false)
        ->assertSee('emca-honeypot', false);

    $this->post(route('invitations.rsvp', $guest->token), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'party_size' => 2,
        'meal_preference' => 'Vegetarian',
        'website' => 'https://spam.example',
    ])->assertRedirect(route('invitations.show', $guest->token));

    expect($guest->fresh()->rsvp_status)->toBe(RsvpStatus::Pending)
        ->and($guest->fresh()->meal_preference)->toBeNull();

    $this->post(route('invitations.rsvp', $guest->token), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'party_size' => 2,
        'meal_preference' => 'Vegetarian',
    ])->assertRedirect(route('invitations.show', $guest->token));

    expect($guest->fresh()->rsvp_status)->toBe(RsvpStatus::Attending)
        ->and($guest->fresh()->party_size)->toBe(2)
        ->and($guest->fresh()->meal_preference)->toBe('Vegetarian');
});

test('create wizard rsvp step explains meal preference toggle', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('name="meal_preferences_enabled"', false)
        ->assertSee(__('When this is on, the public invitation asks attending guests for a meal choice.'));
});

test('join link is only public for published events', function () {
    $draft = Event::factory()->create(['status' => EventStatus::Draft]);
    $published = Event::factory()->published()->create([
        'enabled_modules' => [
            'check_in' => true,
            'committees' => false,
            'messages' => true,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->get(route('events.register.show', $draft->registration_token))->assertNotFound();
    $this->get(route('events.register.show', $published->registration_token))
        ->assertOk()
        ->assertSee('name="website"', false);
});
