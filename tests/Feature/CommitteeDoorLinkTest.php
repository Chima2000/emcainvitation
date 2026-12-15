<?php

use App\CommitteeRole;
use App\Models\Committee;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

function doorEventFor(User $host): Event
{
    return Event::factory()->for($host)->published()->create([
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
}

/**
 * @return array{0: Committee, 1: Committee}
 */
function doorSubCommittee(Event $event, Guest $staff): array
{
    $main = $event->committees()->create([
        'name' => 'Kamati kuu',
        'leader_guest_id' => $staff->id,
    ]);
    $main->guests()->sync([
        $staff->id => ['role' => CommitteeRole::Chair->value],
    ]);

    $committee = $event->committees()->create([
        'name' => 'Usalama',
        'parent_id' => $main->id,
        'leader_guest_id' => $staff->id,
        'is_door' => true,
    ]);
    $committee->guests()->sync([
        $staff->id => ['role' => CommitteeRole::Chair->value],
    ]);

    return [$main, $committee];
}

test('a host can give copy-ready door links and renew them', function () {
    $host = User::factory()->create();
    $event = doorEventFor($host);
    $staff = Guest::factory()->for($event)->create([
        'name' => 'Door Guard',
        'phone' => '0712555666', // required for door OTP
    ]);
    [, $committee] = doorSubCommittee($event, $staff);

    $this->actingAs($host)
        ->post(route('events.committees.door', [$event, $committee]), [
            'guest_id' => $staff->id,
        ])
        ->assertRedirect(route('events.committees.index', $event));

    $staff->refresh();
    $oldToken = $staff->door_token;

    expect($oldToken)->not->toBeNull();

    $this->actingAs($host)
        ->get(route('events.committees.index', $event))
        ->assertOk()
        ->assertSee(__('Copy door link'))
        ->assertSee(route('doors.show', $oldToken), false);

    $this->actingAs($host)
        ->post(route('events.committees.door.rotate', [$event, $committee]), [
            'guest_id' => $staff->id,
        ])
        ->assertRedirect(route('events.committees.index', $event));

    $staff->refresh();

    expect($staff->door_token)->not->toBeNull()
        ->and($staff->door_token)->not->toBe($oldToken);

    $this->get(route('doors.show', $oldToken))->assertNotFound();
    $this->get(route('doors.show', $staff->door_token))->assertOk();
});

test('revoking a door link closes access', function () {
    $host = User::factory()->create();
    $event = doorEventFor($host);
    $staff = Guest::factory()->for($event)->create([
        'door_token' => 'door-token-abc',
        'phone' => '0712555666',
    ]);
    [, $committee] = doorSubCommittee($event, $staff);

    $this->actingAs($host)
        ->delete(route('events.committees.door.close', [$event, $committee]), [
            'guest_id' => $staff->id,
        ])
        ->assertRedirect(route('events.committees.index', $event));

    expect($staff->fresh()->door_token)->toBeNull();
    $this->get(route('doors.show', 'door-token-abc'))->assertNotFound();
});
