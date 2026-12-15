<?php

use App\CommitteeRole;
use App\MeetingAttendance;
use App\Models\CommitteeMeeting;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('a host can create a main committee with officers and only one main is allowed', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $chair = Guest::factory()->for($event)->create(['name' => 'Asha']);
    $secretary = Guest::factory()->for($event)->create(['name' => 'Baraka']);
    $treasurer = Guest::factory()->for($event)->create(['name' => 'Neema']);

    $this->actingAs($host)
        ->post(route('events.committees.store', $event), [
            'kind' => 'main',
            'name' => 'Kamati kuu',
            'leader_guest_id' => $chair->id,
            'secretary_guest_id' => $secretary->id,
            'treasurer_guest_id' => $treasurer->id,
            'participant_ids' => [$chair->id, $secretary->id, $treasurer->id],
        ])
        ->assertRedirect(route('events.committees.index', $event));

    $main = $event->mainCommittee();
    expect($main)->not->toBeNull()
        ->and($main->parent_id)->toBeNull()
        ->and($main->guests()->wherePivot('role', CommitteeRole::Chair->value)->value('guests.id'))->toBe($chair->id)
        ->and($main->guests()->wherePivot('role', CommitteeRole::Secretary->value)->value('guests.id'))->toBe($secretary->id)
        ->and($main->guests()->wherePivot('role', CommitteeRole::Treasurer->value)->value('guests.id'))->toBe($treasurer->id);

    $this->actingAs($host)
        ->from(route('events.committees.index', $event))
        ->post(route('events.committees.store', $event), [
            'kind' => 'main',
            'name' => 'Another main',
            'leader_guest_id' => $chair->id,
            'participant_ids' => [$chair->id],
        ])
        ->assertRedirect(route('events.committees.index', ['event' => $event, 'modal' => 'main']))
        ->assertSessionHasErrors('kind');
});

test('a host can create a door sub-committee under the main committee', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $chair = Guest::factory()->for($event)->create(['phone' => '0711222333']);
    $main = $event->committees()->create([
        'name' => 'Kamati kuu',
        'leader_guest_id' => $chair->id,
    ]);
    $main->guests()->attach($chair->id, ['role' => CommitteeRole::Chair->value]);

    $this->actingAs($host)
        ->post(route('events.committees.store', $event), [
            'kind' => 'sub',
            'parent_id' => $main->id,
            'name' => 'Ulinzi',
            'leader_guest_id' => $chair->id,
            'participant_ids' => [$chair->id],
            'is_door' => '1',
            'door_guest_ids' => [$chair->id],
        ])
        ->assertRedirect(route('events.committees.index', $event));

    $door = $event->committees()->where('is_door', true)->sole();
    expect($door->parent_id)->toBe($main->id)
        ->and($chair->refresh()->door_token)->not->toBeNull();
});

test('the main committee cannot be marked as the door team', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $chair = Guest::factory()->for($event)->create(['phone' => '0711222333']);

    $this->actingAs($host)
        ->from(route('events.committees.index', $event))
        ->post(route('events.committees.store', $event), [
            'kind' => 'main',
            'name' => 'Kamati kuu',
            'leader_guest_id' => $chair->id,
            'participant_ids' => [$chair->id],
            'is_door' => '1',
            'door_guest_ids' => [$chair->id],
        ])
        ->assertRedirect(route('events.committees.index', ['event' => $event, 'modal' => 'main']))
        ->assertSessionHasErrors('is_door');
});

test('a host can record a meeting with attendance', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $chair = Guest::factory()->for($event)->create(['name' => 'Chair Person']);
    $member = Guest::factory()->for($event)->create(['name' => 'Main Member']);
    $subMember = Guest::factory()->for($event)->create(['name' => 'Food Lead']);
    $main = $event->committees()->create([
        'name' => 'Kamati kuu',
        'leader_guest_id' => $chair->id,
    ]);
    $main->guests()->sync([
        $chair->id => ['role' => CommitteeRole::Chair->value],
        $member->id => ['role' => CommitteeRole::Member->value],
    ]);
    $sub = $event->committees()->create([
        'name' => 'Chakula',
        'parent_id' => $main->id,
        'leader_guest_id' => $subMember->id,
    ]);
    $sub->guests()->sync([
        $subMember->id => ['role' => CommitteeRole::Chair->value],
    ]);

    $this->actingAs($host)
        ->get(route('events.committees.index', ['event' => $event, 'modal' => 'meeting']))
        ->assertOk()
        ->assertSee('Chair Person')
        ->assertSee('Main Member')
        ->assertSee('Food Lead')
        ->assertSee(__('Includes main committee officers and every sub-committee member.'));

    $this->actingAs($host)
        ->post(route('events.committee-meetings.store', $event), [
            'committee_id' => $main->id,
            'held_at' => now()->timezone($event->scheduleTimezone())->format('Y-m-d H:i'),
            'title' => 'Kikao cha kwanza',
            'agenda' => 'Budget',
            'minutes' => 'Approved food budget',
            'attendance' => [
                $chair->id => MeetingAttendance::Present->value,
                $member->id => MeetingAttendance::Excused->value,
                $subMember->id => MeetingAttendance::Present->value,
            ],
        ])
        ->assertRedirect(route('events.committees.index', $event));

    $meeting = CommitteeMeeting::query()->where('event_id', $event->id)->sole();
    expect($meeting->title)->toBe('Kikao cha kwanza')
        ->and($meeting->attendees()->wherePivot('attendance', MeetingAttendance::Excused->value)->value('guests.id'))->toBe($member->id)
        ->and($meeting->attendees()->count())->toBe(3);

    $other = User::factory()->create();
    $this->actingAs($other)
        ->post(route('events.committee-meetings.store', $event), [
            'committee_id' => $main->id,
            'held_at' => now()->format('Y-m-d H:i'),
            'title' => 'Hack',
        ])
        ->assertNotFound();
});

test('budget page lists main and sub committees for allocation', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $chair = Guest::factory()->for($event)->create();
    $main = $event->committees()->create(['name' => 'Kamati kuu', 'leader_guest_id' => $chair->id]);
    $sub = $event->committees()->create([
        'name' => 'Chakula',
        'parent_id' => $main->id,
        'leader_guest_id' => $chair->id,
    ]);

    $this->actingAs($host)
        ->get(route('events.budget.index', $event))
        ->assertOk()
        ->assertSee(__('Owned by the main committee'), false)
        ->assertSee($main->name)
        ->assertSee($sub->name)
        ->assertSee(__('Main'), false)
        ->assertSee(__('Sub'), false);
});

test('another host cannot open committees for a foreign event', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($other)
        ->get(route('events.committees.index', $event))
        ->assertNotFound();
});
