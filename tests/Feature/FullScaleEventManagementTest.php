<?php

use App\Actions\VerifyPaymentIntent;
use App\EventStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\PaymentIntent;
use App\Models\TopUpRequest;
use App\Models\User;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use App\PaymentMethod;
use App\RsvpStatus;
use App\Support\EventStatusTransition;
use App\TopUpStatus;

test('create wizard shows the four prompt steps and live preview pane', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee(__('1. Event info'), false)
        ->assertSee(__('2. Template'), false)
        ->assertSee(__('3. RSVP'), false)
        ->assertSee(__('4. Submit'), false)
        ->assertDontSee(__('3. Guests'), false)
        ->assertDontSee(__('5. Preview'), false)
        ->assertSee('emca-create-event-layout', false)
        ->assertSee('emca-create-event-form', false)
        ->assertSee('emca-create-event-preview-pane', false)
        ->assertSee(__('Live preview'), false)
        ->assertSee('data-preview-flip', false)
        ->assertSee('data-preview-rotor', false)
        ->assertSee(__('Show back'), false)
        ->assertSee('name="description"', false)
        ->assertSee('name="maps_url"', false)
        ->assertSee('name="rsvp_deadline"', false)
        ->assertDontSee('data-draft-guests', false)
        ->assertSee('enctype="multipart/form-data"', false);
});

test('creating an event stores schedule rsvp config and redirects to guests', function () {
    $host = User::factory()->create();

    $response = $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Harusi ya Amina',
            'type' => 'wedding',
            'intent' => 'draft',
            'description' => 'Family celebration',
            'host_name' => $host->name,
            'venue' => 'Arusha',
            'address' => 'Njiro Road',
            'maps_url' => 'https://maps.google.com/?q=Arusha',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addWeek()->addHours(6)->format('Y-m-d\TH:i'),
            'rsvp_deadline' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'allow_plus_ones' => '1',
            'max_plus_ones' => 2,
            'max_attendance' => 100,
            'special_instructions' => 'Use gate B',
            'enabled_modules' => [
                'check_in' => '1',
                'messages' => '1',
            ],
        ]);

    $event = Event::query()->where('title', 'Harusi ya Amina')->sole();

    $response->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'add']));

    expect($event->description)->toBe('Family celebration')
        ->and($event->address)->toBe('Njiro Road')
        ->and($event->maps_url)->toBe('https://maps.google.com/?q=Arusha')
        ->and($event->starts_at)->not->toBeNull()
        ->and($event->ends_at)->not->toBeNull()
        ->and($event->allow_plus_ones)->toBeTrue()
        ->and($event->max_plus_ones)->toBe(2)
        ->and($event->max_attendance)->toBe(100)
        ->and($event->special_instructions)->toBe('Use gate B')
        ->and($event->guests()->count())->toBe(0);

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Seeded Guests Event',
            'type' => 'wedding',
            'intent' => 'draft',
            'host_name' => $host->name,
            'venue' => 'Arusha',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'draft_guests' => [
                ['name' => 'VIP Guest', 'phone' => '0712000001', 'is_vip' => true],
                ['name' => 'Regular Guest', 'phone' => '0712000002', 'is_vip' => false],
            ],
        ]);

    $seeded = Event::query()->where('title', 'Seeded Guests Event')->sole();

    expect($seeded->guests()->count())->toBe(2)
        ->and($seeded->guests()->where('is_vip', true)->count())->toBe(1);
});

test('event status transitions enforce allowed moves', function () {
    $transitions = new EventStatusTransition;
    $event = Event::factory()->create(['status' => EventStatus::Draft]);

    $transitions->apply($event, EventStatus::Cancelled);
    expect($event->status)->toBe(EventStatus::Cancelled);

    expect(fn () => $transitions->apply($event, EventStatus::Published))
        ->toThrow(InvalidArgumentException::class);
});

test('hosts can archive and cancel events from settings', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['status' => EventStatus::Draft]);

    $this->actingAs($host)
        ->post(route('events.status.update', $event), ['status' => EventStatus::Cancelled->value])
        ->assertRedirect();

    expect($event->refresh()->status)->toBe(EventStatus::Cancelled);

    $this->actingAs($host)
        ->post(route('events.status.update', $event), ['status' => EventStatus::Draft->value])
        ->assertRedirect();

    expect($event->refresh()->status)->toBe(EventStatus::Draft);

    $this->actingAs($host)
        ->post(route('events.status.update', $event), ['status' => EventStatus::Archived->value])
        ->assertRedirect();

    expect($event->refresh()->status)->toBe(EventStatus::Archived);
});

test('rsvp respects deadline plus-ones and max attendance', function () {
    $event = Event::factory()->create([
        'status' => EventStatus::Published,
        'rsvp_deadline' => now()->subHour(),
        'allow_plus_ones' => true,
        'max_plus_ones' => 1,
        'max_attendance' => 2,
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->post(route('invitations.rsvp', $guest->token), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'party_size' => 2,
    ])->assertRedirect()->assertSessionHasErrors('rsvp_status');

    $event->update(['rsvp_deadline' => now()->addDay()]);

    $this->post(route('invitations.rsvp', $guest->token), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'party_size' => 3,
    ])->assertRedirect()->assertSessionHasErrors('party_size');

    Guest::factory()->for($event)->attending()->create(['party_size' => 2]);

    $this->post(route('invitations.rsvp', $guest->token), [
        'rsvp_status' => RsvpStatus::Attending->value,
        'party_size' => 1,
    ])->assertRedirect()->assertSessionHasErrors('party_size');
});

test('vip guests can be filtered on the event workspace', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Guest::factory()->for($event)->vip()->create(['name' => 'Vip Person']);
    Guest::factory()->for($event)->create(['name' => 'Normal Person']);

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'vip' => 1]))
        ->assertOk()
        ->assertViewHas('guests', fn ($guests): bool => $guests->count() === 1 && $guests->first()->name === 'Vip Person')
        ->assertViewHas('vipOnly', true);
});

test('rsvp csv export includes vip and reply columns', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Guest::factory()->for($event)->vip()->attending()->create(['name' => 'Export Guest']);

    $response = $this->actingAs($host)
        ->get(route('events.rsvp.export', $event))
        ->assertOk();

    $content = $response->streamedContent();

    expect($content)->toContain('Export Guest')->toContain('yes');
});

test('gateway verification credits a pending top-up payment intent', function () {
    $host = User::factory()->create(['wallet_balance' => 0]);
    $topUp = TopUpRequest::factory()->for($host)->create([
        'amount' => 25000,
        'method' => PaymentMethod::Mpesa,
        'status' => TopUpStatus::Pending,
        'reference' => 'MPXTEST123',
    ]);
    $intent = PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'top_up_request_id' => $topUp->id,
        'amount' => 25000,
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_verify_test_1',
    ]);

    $this->post(route('payments.webhook'), [
        'provider_reference' => 'pi_verify_test_1',
        'status' => 'paid',
        'signature' => config('emca.payments.webhook_secret'),
    ])->assertOk();

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Paid)
        ->and($topUp->refresh()->status)->toBe(TopUpStatus::Approved)
        ->and($host->refresh()->wallet_balance)->toBe(25000);
});

test('gateway verification rejects unpaid payloads', function () {
    $host = User::factory()->create();
    $intent = PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'amount' => 5000,
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_verify_fail_1',
    ]);

    $this->post(route('payments.webhook'), [
        'provider_reference' => 'pi_verify_fail_1',
        'status' => 'failed',
        'signature' => config('emca.payments.webhook_secret'),
    ])->assertStatus(422);

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Failed);
});

test('event show hides disabled module pills and shows analytics', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => false,
            'committees' => false,
            'messages' => true,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('id="overview"', false)
        ->assertSee(route('events.analytics', $event), false)
        ->assertSee(__('Open analytics'))
        ->assertSee(route('events.settings', $event), false)
        ->assertSee(route('events.messages.index', $event), false)
        ->assertDontSee(route('events.pledges.index', $event), false)
        ->assertDontSee(route('events.door', $event), false);

    $this->actingAs($host)
        ->get(route('events.analytics', $event))
        ->assertOk()
        ->assertSee('id="analytics"', false)
        ->assertSee(__('Export RSVP CSV'));
});

test('verify payment intent action is idempotent when already paid', function () {
    $host = User::factory()->create(['wallet_balance' => 1000]);
    $topUp = TopUpRequest::factory()->for($host)->create([
        'amount' => 1000,
        'status' => TopUpStatus::Approved,
        'reference' => 'ALREADYPAID1',
    ]);
    $intent = PaymentIntent::factory()->for($host)->paid()->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'top_up_request_id' => $topUp->id,
        'amount' => 1000,
        'provider_reference' => 'pi_already_paid',
    ]);

    $result = app(VerifyPaymentIntent::class)->handle($intent, ['status' => 'paid'], force: true);

    expect($result->status)->toBe(PaymentIntentStatus::Paid)
        ->and($host->refresh()->wallet_balance)->toBe(1000);
});
