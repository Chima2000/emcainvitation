<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\RsvpStatus;

test('workspace overview shows analytics empty state and settings payment timezone', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create([
        'timezone' => 'Africa/Nairobi',
        'venue' => 'KICC Nairobi',
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('id="overview"', false)
        ->assertSee(route('events.analytics', $event), false)
        ->assertSee(__('Open analytics'))
        ->assertSee(route('events.settings', $event), false)
        ->assertSee(__('Open settings'))
        ->assertDontSee(__('Timezone: :tz', ['tz' => 'Africa/Nairobi']));

    $this->actingAs($host)
        ->get(route('events.analytics', $event))
        ->assertOk()
        ->assertSee('id="analytics"', false)
        ->assertSee(__('Snapshot'))
        ->assertSee(__('No guests yet. Add guests or share the signup link to see RSVP and open rates here.'))
        ->assertSee(route('events.guests.index', ['event' => $event, 'modal' => 'add']), false)
        ->assertDontSee('id="emca-dashboard-data"', false)
        ->assertDontSee('data-emca-chart', false)
        ->assertDontSee('<h2 class="h5 mb-0">'.e(__('Analytics')).'</h2>', false);

    $this->actingAs($host)
        ->get(route('events.settings', $event))
        ->assertOk()
        ->assertSee(__('Payment'))
        ->assertSee('Africa/Nairobi')
        ->assertSee('id="settings"', false);
});

test('workspace analytics shows rates when guests exist', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create();
    Guest::factory()->for($event)->create([
        'rsvp_status' => RsvpStatus::Attending,
        'sent_at' => now()->subDay(),
        'opened_at' => now()->subHour(),
    ]);
    Guest::factory()->for($event)->create([
        'rsvp_status' => RsvpStatus::Declined,
        'sent_at' => now()->subDay(),
    ]);

    $this->actingAs($host)
        ->get(route('events.analytics', $event))
        ->assertOk()
        ->assertSee(__('Guest replies'))
        ->assertSee(__('Door check-in'))
        ->assertSee(__('Guest funnel'))
        ->assertSee(__('Open rate'))
        ->assertSee('id="emca-dashboard-data"', false)
        ->assertSee('data-emca-chart="replies"', false)
        ->assertSee('data-emca-chart="checkIn"', false)
        ->assertSee('data-emca-chart="funnel"', false)
        ->assertSee('data-emca-style="compact"', false)
        ->assertSee(route('events.guests.index', ['event' => $event, 'rsvp' => RsvpStatus::Pending->value]), false)
        ->assertDontSee(__('Breakdown'))
        ->assertDontSee(__('Attending seats'))
        ->assertDontSee(__('No guests yet. Add guests or share the signup link to see RSVP and open rates here.'));
});

test('changing venue on a published invitation flags the schedule notice banner', function () {
    $host = User::factory()->create();
    $template = InvitationTemplate::factory()->create();
    $event = Event::factory()->for($host)->published()->create([
        'invitation_template_id' => $template->id,
        'venue' => 'Old Hall',
        'schedule_change_notice_at' => null,
    ]);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'venue' => 'New Gardens',
            'intent' => 'draft',
        ]))
        ->assertRedirect(route('events.design.edit', $event));

    expect($event->refresh()->venue)->toBe('New Gardens')
        ->and($event->schedule_change_notice_at)->not->toBeNull();

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(__('Date or venue changed after publish'))
        ->assertSee('data-schedule-change-notice', false);
});

test('draft venue changes do not raise the schedule notice', function () {
    $host = User::factory()->create();
    $template = InvitationTemplate::factory()->create();
    $event = Event::factory()->for($host)->draft()->create([
        'invitation_template_id' => $template->id,
        'venue' => 'Draft Venue',
    ]);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'venue' => 'Still Draft',
            'intent' => 'draft',
        ]))
        ->assertRedirect();

    expect($event->refresh()->schedule_change_notice_at)->toBeNull();
});

test('host can dismiss the schedule change notice', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create([
        'schedule_change_notice_at' => now(),
    ]);

    $this->actingAs($host)
        ->post(route('events.schedule-notice.dismiss', $event))
        ->assertRedirect(route('events.show', $event));

    expect($event->refresh()->schedule_change_notice_at)->toBeNull();

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertDontSee('data-schedule-change-notice', false);
});

test('another host cannot dismiss schedule notice', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($owner)->published()->create([
        'schedule_change_notice_at' => now(),
    ]);

    $this->actingAs($other)
        ->post(route('events.schedule-notice.dismiss', $event))
        ->assertNotFound();

    expect($event->refresh()->schedule_change_notice_at)->not->toBeNull();
});
