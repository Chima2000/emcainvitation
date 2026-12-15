<?php

use App\EventStatus;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\PaymentStatus;
use App\Support\CategoryCardWording;

test('a host submit publishes the event directly', function () {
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

    expect($event->status)->toBe(EventStatus::Published)
        ->and($event->invite_line)->toBe('Familia ya Mwangi wanayofuraha kukualika')
        ->and($event->is_public)->toBeTrue()
        ->and($event->moduleEnabled('pledges'))->toBeTrue()
        ->and($event->moduleEnabled('budget'))->toBeFalse()
        ->and($event->public_id)->not->toBeEmpty()
        ->and(route('events.show', $event))->not->toContain('/events/'.$event->id);

    expect(ActivityLog::query()->where('event_id', $event->id)->where('action', 'event.published')->exists())->toBeTrue();
});

test('a host draft save does not publish', function () {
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

test('a host cannot mass-assign published status without submit intent', function () {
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

test('publish is blocked when invitation text fails content moderation', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->from(route('events.index', ['new' => 1]))
        ->post(route('events.store'), [
            'title' => 'Party with fuck language',
            'type' => 'other',
            'intent' => 'submit',
            'host_name' => $host->name,
            'venue' => 'Makuti Hall',
            'event_date' => now()->addDays(10)->format('Y-m-d\TH:i'),
            'message' => 'Welcome everyone',
        ])
        ->assertRedirect(route('events.index', ['new' => 1]))
        ->assertSessionHasErrors('title', errorBag: 'createEvent');

    expect(Event::query()->count())->toBe(0)
        ->and(ActivityLog::query()->where('action', 'moderation.blocked')->exists())->toBeTrue();
});

test('admin event show surfaces payment modules timezone and activity without host workspace', function () {
    $admin = User::factory()->superAdmin()->create();
    $event = Event::factory()->create([
        'title' => 'Harusi ya Admin Audit',
        'status' => EventStatus::Published,
        'payment_status' => PaymentStatus::Paid,
        'timezone' => 'Africa/Nairobi',
        'enabled_modules' => [
            'check_in' => true,
            'committees' => true,
            'messages' => false,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    ActivityLog::query()->create([
        'user_id' => $event->user_id,
        'event_id' => $event->id,
        'action' => 'event.published',
        'properties' => ['status' => 'published'],
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.events.show', $event))
        ->assertOk()
        ->assertSee('Harusi ya Admin Audit')
        ->assertSee(__('labels.payment_statuses.paid'))
        ->assertSee('Africa/Nairobi')
        ->assertSee(__('Door check-in'))
        ->assertSee(__('Committees'))
        ->assertSee(__('Host account'))
        ->assertSee(__('Activity'))
        ->assertSee(__('labels.activity_actions.event.published'))
        ->assertDontSee(__('Host workspace'))
        ->assertDontSee(__('Confirm event'))
        ->assertDontSee(__('Waiting for admin confirmation.'))
        ->assertSee(route('admin.users.show', $event->user), false);

    $this->actingAs($admin)
        ->get(route('events.show', $event))
        ->assertRedirect(route('admin.dashboard'));
});

test('admin events list filters by payment status', function () {
    $admin = User::factory()->superAdmin()->create();
    Event::factory()->create([
        'title' => 'Paid wedding',
        'payment_status' => PaymentStatus::Paid,
        'status' => EventStatus::Published,
    ]);
    Event::factory()->create([
        'title' => 'Unpaid draft',
        'payment_status' => PaymentStatus::Unpaid,
        'status' => EventStatus::Draft,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.events.index', ['payment_status' => 'paid']))
        ->assertOk()
        ->assertSee('Paid wedding')
        ->assertDontSee('Unpaid draft')
        ->assertDontSee('status='.EventStatus::PendingReview->value, false);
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
        ->assertSee(__('Publish'))
        ->assertDontSee(__('Choose “Waiting for admin verification” when the card is ready. An admin must verify before the event is published.'), false);
});
