<?php

use App\MessageChannel;
use App\MessagePurpose;
use App\MessageStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Models\OutboundMessage;
use App\Models\User;

test('a host sees only their own outbound messages on the report', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'Harusi ya Neema']);
    $foreign = Event::factory()->for($other)->create(['title' => 'Other gathering']);
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha Mushi', 'phone' => '0712345678']);

    OutboundMessage::factory()->for($event)->create([
        'guest_id' => $guest->id,
        'recipient_name' => 'Asha Mushi',
        'recipient_address' => '0712345678',
        'purpose' => MessagePurpose::Invitation,
        'channel' => MessageChannel::Whatsapp,
        'status' => MessageStatus::Sent,
        'cost' => 1300,
        'body' => 'Karibu Asha',
    ]);
    OutboundMessage::factory()->for($foreign)->create([
        'purpose' => MessagePurpose::Invitation,
        'body' => 'Foreign message',
        'recipient_name' => 'Secret Guest',
    ]);

    $this->actingAs($host)
        ->get(route('messages.index'))
        ->assertOk()
        ->assertSee('Harusi ya Neema')
        ->assertSee('Asha Mushi')
        ->assertDontSee('Other gathering')
        ->assertDontSee('Secret Guest')
        ->assertViewHas('totals', fn (array $totals): bool => $totals['messages'] === 1 && $totals['charged'] === 1300);
});

test('a host can filter the message report by purpose and status', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $inviteGuest = Guest::factory()->for($event)->create(['name' => 'Invite Guest']);
    $reminderGuest = Guest::factory()->for($event)->create(['name' => 'Reminder Guest']);

    OutboundMessage::factory()->for($event)->create([
        'guest_id' => $inviteGuest->id,
        'purpose' => MessagePurpose::Invitation,
        'status' => MessageStatus::Delivered,
        'body' => 'Invitation body',
    ]);
    OutboundMessage::factory()->for($event)->queuedSms()->create([
        'guest_id' => $reminderGuest->id,
        'purpose' => MessagePurpose::Reminder,
        'body' => 'Reminder body',
    ]);

    $this->actingAs($host)
        ->get(route('messages.index', ['purpose' => 'reminder', 'status' => 'queued']))
        ->assertOk()
        ->assertSee('Reminder Guest')
        ->assertDontSee('Invite Guest')
        ->assertViewHas('totals', fn (array $totals): bool => $totals['messages'] === 1 && $totals['queued'] === 1);
});

test('leads cannot open the host message report', function () {
    $lead = User::factory()->lead()->create();

    $this->actingAs($lead)
        ->get(route('messages.index'))
        ->assertRedirect(route('become-host.create'));
});

test('hosts without a subscription are sent to choose a plan before the message report', function () {
    $host = User::factory()->withoutSubscription()->create();

    $this->actingAs($host)
        ->get(route('messages.index'))
        ->assertRedirect(route('subscription.index'));
});

test('guests must sign in to open the message report', function () {
    $this->get(route('messages.index'))->assertRedirect(route('login'));
});
