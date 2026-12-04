<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\PledgeStatus;

test('a guest can self-register through the event signup link', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => true,
            'committees' => false,
            'messages' => true,
            'pledges' => true,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->get(route('events.register.show', $event->registration_token))
        ->assertOk()
        ->assertSee($event->title)
        ->assertSee(__('Optional pledge'));

    $this->post(route('events.register.store', $event->registration_token), [
        'name' => 'Asha Mushi',
        'phone' => '0712345678',
        'email' => 'asha@example.com',
        'party_size' => 2,
        'pledge_amount' => 25000,
        'pledge_notes' => 'Family gift',
    ])->assertRedirect();

    $guest = Guest::query()->where('event_id', $event->id)->where('name', 'Asha Mushi')->first();

    expect($guest)->not->toBeNull()
        ->and($guest->phone)->toBe('0712345678')
        ->and($event->pledges()->where('guest_id', $guest->id)->value('amount'))->toBe(25000)
        ->and($event->pledges()->where('guest_id', $guest->id)->first()?->status)->toBe(PledgeStatus::Pending);
});

test('pledge fields are hidden when the pledges module is off', function () {
    $event = Event::factory()->create([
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

    $this->get(route('events.register.show', $event->registration_token))
        ->assertOk()
        ->assertDontSee(__('Optional pledge'));
});

test('a host can rotate the guest signup link', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $oldToken = $event->registration_token;

    $response = $this->actingAs($host)
        ->post(route('events.registration.rotate', $event));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith(route('events.show', $event));

    $event->refresh();

    expect($event->registration_token)->not->toBe($oldToken);

    $this->get(route('events.register.show', $oldToken))->assertNotFound();
    $this->get(route('events.register.show', $event->registration_token))->assertOk();
});

test('disabled pledge module rejects pledge writes', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => false,
            'committees' => false,
            'messages' => false,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($host)
        ->post(route('events.pledges.store', $event), [
            'donor_name' => 'Asha',
            'amount' => 1000,
            'status' => PledgeStatus::Pending->value,
        ])
        ->assertNotFound();
});
