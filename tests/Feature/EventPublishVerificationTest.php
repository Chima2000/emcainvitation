<?php

use App\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Support\CategoryCardWording;

test('a host submit waits for admin verification', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Harusi ya Asha',
            'type' => 'wedding',
            'intent' => 'submit',
            'host_name' => $host->name,
            'invite_line' => 'Familia ya Mwangi wanayofuraha kukualika',
            'guest_title_line' => 'NDG / BW&BI / MWL',
            'closing_line' => 'Kufika kwako ndio mafanikio ya harusi hii.',
            'contact_line' => 'Mawasiliano: 0712 000 111',
            'venue' => 'Serena Hotel',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'is_public' => '1',
            'enabled_modules' => [
                'check_in' => '1',
                'messages' => '1',
                'pledges' => '1',
            ],
        ])
        ->assertRedirect();

    $event = Event::query()->sole();

    expect($event->status)->toBe(EventStatus::PendingReview)
        ->and($event->admin_verified_at)->toBeNull()
        ->and($event->invite_line)->toBe('Familia ya Mwangi wanayofuraha kukualika')
        ->and($event->is_public)->toBeTrue()
        ->and($event->moduleEnabled('pledges'))->toBeTrue()
        ->and($event->moduleEnabled('budget'))->toBeFalse()
        ->and($event->public_id)->not->toBeEmpty()
        ->and(route('events.show', $event))->not->toContain('/events/'.$event->id);
});

test('a host draft save does not submit for verification', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Send Off ya Neema',
            'type' => 'other',
            'intent' => 'draft',
            'host_name' => $host->name,
            'venue' => 'Makuti Hall',
            'event_date' => now()->addDays(10)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    expect(Event::query()->sole()->status)->toBe(EventStatus::Draft);
});

test('a host cannot publish directly without admin verification', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Send Off ya Neema',
            'type' => 'other',
            'status' => EventStatus::Published->value,
            'intent' => 'draft',
            'host_name' => $host->name,
            'venue' => 'Makuti Hall',
            'event_date' => now()->addDays(10)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    expect(Event::query()->sole()->status)->toBe(EventStatus::Draft);
});

test('an admin can verify and publish a pending event', function () {
    $admin = User::factory()->superAdmin()->create();
    $event = Event::factory()->create([
        'status' => EventStatus::PendingReview,
        'is_public' => true,
        'admin_verified_at' => null,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.events.verify', $event))
        ->assertRedirect()
        ->assertSessionHas('status', __('Event verified and published.'));

    $event->refresh();

    expect($event->status)->toBe(EventStatus::Published)
        ->and($event->admin_verified_at)->not->toBeNull()
        ->and($event->admin_verified_by)->toBe($admin->id);
});

test('the create event form shows faded placeholders and independent preview panes', function () {
    $host = User::factory()->create();
    $defaultWording = CategoryCardWording::for(
        EventCategory::options()->first()?->slug
    );

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('emca-create-event-preview-pane', false)
        ->assertSee('emca-create-event-form', false)
        ->assertSee('name="invite_line"', false)
        ->assertSee('data-category-wording=', false)
        ->assertSee($defaultWording['invite_line'], false)
        ->assertSee(CategoryCardWording::for('contribution')['kicker'], false)
        ->assertSee(CategoryCardWording::for('funeral')['kicker'], false)
        ->assertDontSee(__('Choose “Waiting for admin verification” when the card is ready. An admin must verify before the event is published.'), false);
});
