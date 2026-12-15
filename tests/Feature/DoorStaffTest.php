<?php

use App\CommitteeRole;
use App\Models\Committee;
use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\UserRole;

function makeDoorCommittee(Event $event, Guest $leader, array $memberIds = []): Committee
{
    $main = $event->committees()->create([
        'name' => 'Kamati kuu',
        'leader_guest_id' => $leader->id,
    ]);
    $main->guests()->sync([
        $leader->id => ['role' => CommitteeRole::Chair->value],
    ]);

    $committee = $event->committees()->create([
        'name' => 'Door',
        'parent_id' => $main->id,
        'leader_guest_id' => $leader->id,
        'is_door' => true,
    ]);

    $ids = $memberIds === [] ? [$leader->id] : $memberIds;
    $sync = [];
    foreach ($ids as $id) {
        $sync[$id] = ['role' => (int) $id === (int) $leader->id ? CommitteeRole::Chair->value : CommitteeRole::Member->value];
    }
    $committee->guests()->sync($sync);

    return $committee;
}

test('a committee member must verify by SMS before checking guests in', function () {
    fakeSmsGateway();

    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'Harusi ya Asha']);
    $staff = Guest::factory()->for($event)->create(['name' => 'Baraka Mollel', 'phone' => '0711111111']);
    $guest = Guest::factory()->for($event)->create([
        'name' => 'Asha Mushi',
        'phone' => '0712345678',
        'party_size' => 3,
        'table_name' => 'High table',
        'serial' => 'EM-366693',
    ]);
    $committee = makeDoorCommittee($event, $staff);

    $this->actingAs($host)
        ->post(route('events.committees.door', [$event, $committee]), ['guest_id' => $staff->id])
        ->assertRedirect();

    $token = $staff->refresh()->door_token;

    expect($token)->not->toBeNull();

    $this->get(route('doors.show', $token))
        ->assertOk()
        ->assertSee(__('Verify door access'))
        ->assertSee(__('Send SMS code'))
        ->assertDontSee('data-door-card', false)
        ->assertDontSee('0711111111')
        ->assertDontSee(route('wallet.index'), false);

    $this->post(route('doors.store', $token), ['code' => 'EM-366693'])
        ->assertRedirect(route('doors.show', $token))
        ->assertSessionHasErrors('code');

    expect($guest->fresh()->checked_in_at)->toBeNull();

    $this->post(route('doors.otp.send', $token))
        ->assertRedirect(route('doors.show', $token))
        ->assertSessionHas('status');

    $this->post(route('doors.otp.verify', $token), ['code' => '000000'])
        ->assertRedirect(route('doors.show', $token))
        ->assertSessionHasErrors('code');

    $this->post(route('doors.otp.verify', $token), ['code' => lastSentSmsCode()])
        ->assertRedirect(route('doors.show', $token));

    $this->get(route('doors.show', $token))
        ->assertOk()
        ->assertSee('Baraka Mollel')
        ->assertSee('data-door-card', false)
        ->assertSee('data-door-refresh', false)
        ->assertSee(__('Refresh'), false)
        ->assertSee(__('Recent arrivals'), false)
        ->assertSee(__('Open camera'), false)
        ->assertSee(__('Card number or code'), false);

    $this->post(route('doors.store', $token), ['code' => 'EM-366693'])
        ->assertRedirect(route('doors.show', $token))
        ->assertSessionHas('check_in', 'verified');

    $this->get(route('doors.show', $token))
        ->assertOk()
        ->assertSee('data-door-result="verified"', false)
        ->assertSee('Asha Mushi')
        ->assertSee(__('Party size :count', ['count' => 3]))
        ->assertSee('High table')
        ->assertDontSee('0712345678');

    expect($guest->refresh()->checked_in_at)->not->toBeNull();
});

test('a host cannot give a door link without a phone number', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $staff = Guest::factory()->for($event)->create(['name' => 'No Phone', 'phone' => null]);
    $committee = makeDoorCommittee($event, $staff);

    $this->actingAs($host)
        ->from(route('events.committees.index', $event))
        ->post(route('events.committees.door', [$event, $committee]), ['guest_id' => $staff->id])
        ->assertRedirect(route('events.committees.index', $event))
        ->assertSessionHasErrors('guest_id');

    expect($staff->refresh()->door_token)->toBeNull();
});

test('a door link stops when the person leaves every committee', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $staff = Guest::factory()->for($event)->create(['door_token' => 'door-token-asha', 'phone' => '0711222333']);
    $committee = makeDoorCommittee($event, $staff);
    $committee->forceFill(['door_guest_id' => $staff->id])->save();

    $this->actingAs($host)
        ->delete(route('events.committees.destroy', [$event, $committee]))
        ->assertRedirect();

    expect($staff->refresh()->door_token)->toBeNull();

    $this->get(route('doors.show', 'door-token-asha'))->assertNotFound();
});

test('a trial cannot open a door link', function () {
    $lead = User::factory()->create(['role' => UserRole::Lead]);
    $event = Event::factory()->for($lead)->create();
    $staff = Guest::factory()->for($event)->create(['phone' => '0711000001']);
    $committee = makeDoorCommittee($event, $staff);

    $this->actingAs($lead)
        ->post(route('events.committees.door', [$event, $committee]), ['guest_id' => $staff->id])
        ->assertRedirect(route('become-host.create'));

    expect($staff->refresh()->door_token)->toBeNull();
});

test('members of the one door committee can each hold a door link', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $holder = Guest::factory()->for($event)->create(['name' => 'Baraka Mollel', 'phone' => '0711111111']);
    $other = Guest::factory()->for($event)->create(['name' => 'Asha Mushi', 'phone' => '0712222222']);
    $outsider = Guest::factory()->for($event)->create(['name' => 'Neema Lyimo', 'phone' => '0713333333']);

    $this->actingAs($host)
        ->post(route('events.committees.store', $event), [
            'kind' => 'main',
            'name' => 'Kamati kuu',
            'leader_guest_id' => $holder->id,
            'participant_ids' => [$holder->id, $other->id, $outsider->id],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $main = $event->mainCommittee();

    $this->actingAs($host)
        ->post(route('events.committees.store', $event), [
            'kind' => 'sub',
            'parent_id' => $main->id,
            'name' => 'Door',
            'leader_guest_id' => $holder->id,
            'participant_ids' => [$holder->id, $other->id],
            'is_door' => '1',
            'door_guest_ids' => [$holder->id],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $committee = $event->committees()->where('name', 'Door')->first();
    $token = $holder->refresh()->door_token;

    expect($committee->is_door)->toBeTrue()
        ->and($committee->parent_id)->toBe($main->id)
        ->and($token)->not->toBeNull()
        ->and($other->refresh()->door_token)->toBeNull();

    $this->actingAs($host)
        ->get(route('events.committees.index', $event))
        ->assertOk()
        ->assertSee(__('Door committee'))
        ->assertSee(route('doors.show', $token), false)
        ->assertDontSee(__('This sub-committee works the door'));

    $this->actingAs($host)
        ->from(route('events.committees.index', $event))
        ->post(route('events.committees.store', $event), [
            'kind' => 'sub',
            'parent_id' => $main->id,
            'name' => 'Food',
            'leader_guest_id' => $outsider->id,
            'participant_ids' => [$outsider->id],
            'is_door' => '1',
            'door_guest_ids' => [$outsider->id],
        ])
        ->assertRedirect(route('events.committees.index', ['event' => $event, 'modal' => 'sub']))
        ->assertSessionHasErrors([
            'is_door' => __('This event already has a door committee.'),
        ]);

    expect($event->committees()->where('is_door', true)->count())->toBe(1);

    $food = $event->committees()->create([
        'name' => 'Food',
        'parent_id' => $main->id,
        'leader_guest_id' => $outsider->id,
    ]);
    $food->guests()->sync([$outsider->id => ['role' => CommitteeRole::Chair->value]]);

    $this->actingAs($host)
        ->get(route('events.committees.index', $event))
        ->assertOk()
        ->assertSee(route('events.committees.door', [$event, $committee]), false)
        ->assertDontSee(route('events.committees.door', [$event, $food]), false);
    $this->actingAs($host)
        ->post(route('events.committees.door', [$event, $food]), ['guest_id' => $outsider->id])
        ->assertNotFound();

    $page = $this->actingAs($host)
        ->from(route('events.show', $event))
        ->followingRedirects()
        ->post(route('events.committees.door', [$event, $committee]), ['guest_id' => $other->id]);

    $page->assertOk()
        ->assertSee('data-committee-notice', false)
        ->assertSee('data-emca-persist', false)
        ->assertSee(__('Door link for :name is ready.', ['name' => 'Asha Mushi']), false)
        ->assertSee(__('Revoke'), false)
        ->assertSee(route('doors.show', $holder->door_token), false)
        ->assertSee(__('Remove this committee from the door link'))
        ->assertDontSee('role="status" data-emca-dismiss', false)
        ->assertSee(__('Copy door link'))
        ->assertSee(route('events.committees.door.rotate', [$event, $committee]), false);

    expect($page->getContent())->not->toContain('data-committee-add="'.$committee->id.'"');

    $holderToken = $holder->refresh()->door_token;
    $otherToken = $other->refresh()->door_token;

    expect($holderToken)->not->toBeNull()
        ->and($otherToken)->not->toBeNull()
        ->and($holderToken)->not->toBe($otherToken);

    $this->get(route('doors.show', $holderToken))->assertOk()->assertSee(__('Verify door access'));
    $this->get(route('doors.show', $otherToken))->assertOk()->assertSee(__('Verify door access'));

    $this->actingAs($host)
        ->from(route('events.show', $event))
        ->followingRedirects()
        ->delete(route('events.committees.door.close', [$event, $committee]), ['guest_id' => $other->id])
        ->assertOk()
        ->assertSee(__(':name was removed from the door link.', ['name' => 'Asha Mushi']), false);

    expect($other->refresh()->door_token)->toBeNull();
    $this->get(route('doors.show', $otherToken))->assertNotFound();
});

test('the door page shows crew access and returns there after giving a link', function () {
    $host = User::factory()->create();
    $otherHost = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $staff = Guest::factory()->for($event)->create(['name' => 'Baraka Mollel', 'phone' => '0711111111']);
    $committee = makeDoorCommittee($event, $staff);

    $this->actingAs($otherHost)
        ->get(route('events.door', $event))
        ->assertNotFound();

    $this->actingAs($host)
        ->get(route('events.door', $event))
        ->assertOk()
        ->assertSee(__('Crew access'))
        ->assertSee('id="door-crew-modal"', false)
        ->assertSee(__('Give the door link'));

    $this->actingAs($host)
        ->get(route('events.door', ['event' => $event, 'modal' => 'crew']))
        ->assertOk()
        ->assertSee('id="door-crew-modal"', false)
        ->assertSee('data-emca-open="1"', false);

    $this->actingAs($host)
        ->post(route('events.committees.door', [$event, $committee]), [
            'guest_id' => $staff->id,
            'return' => 'door',
        ])
        ->assertRedirect(route('events.door', ['event' => $event, 'modal' => 'crew']))
        ->assertSessionHas('status', __('Door link for :name is ready.', ['name' => 'Baraka Mollel']));

    $token = $staff->refresh()->door_token;

    expect($token)->not->toBeNull();

    $this->get(route('doors.show', $token))
        ->assertOk()
        ->assertSee(__('Verify door access'));

    $this->actingAs($host)
        ->get(route('events.door', ['event' => $event, 'modal' => 'crew']))
        ->assertOk()
        ->assertSee(route('doors.show', $token), false)
        ->assertSee(__('Copy door link'))
        ->assertSee(__('Renew door link'))
        ->assertSee(__('Revoke'));
});

test('door crew modal empty state points to committees when there is no door committee', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->get(route('events.door', ['event' => $event, 'modal' => 'crew']))
        ->assertOk()
        ->assertSee(__('Create a door sub-committee on Committees first, then give crew door links here.'))
        ->assertSee(route('events.committees.index', $event), false);
});

test('each door link must belong to a selected member', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    $leader = Guest::factory()->for($event)->create(['phone' => '0711444555']);
    $other = Guest::factory()->for($event)->create(['phone' => '0711666777']);

    $this->actingAs($host)
        ->post(route('events.committees.store', $event), [
            'kind' => 'main',
            'name' => 'Kamati kuu',
            'leader_guest_id' => $leader->id,
            'participant_ids' => [$leader->id, $other->id],
        ])
        ->assertRedirect();

    $main = $event->mainCommittee();

    $this->actingAs($host)
        ->from(route('events.committees.index', $event))
        ->post(route('events.committees.store', $event), [
            'kind' => 'sub',
            'parent_id' => $main->id,
            'name' => 'Door',
            'leader_guest_id' => $leader->id,
            'participant_ids' => [$leader->id],
            'is_door' => '1',
            'door_guest_ids' => [$other->id],
        ])
        ->assertRedirect(route('events.committees.index', ['event' => $event, 'modal' => 'sub']))
        ->assertSessionHasErrors([
            'door_guest_ids' => __('Each door link must belong to a selected member of this committee.'),
        ]);

    $this->actingAs($host)
        ->from(route('events.committees.index', $event))
        ->post(route('events.committees.store', $event), [
            'kind' => 'sub',
            'parent_id' => $main->id,
            'name' => 'Door',
            'leader_guest_id' => $leader->id,
            'participant_ids' => [$leader->id],
            'is_door' => '1',
        ])
        ->assertRedirect(route('events.committees.index', ['event' => $event, 'modal' => 'sub']))
        ->assertSessionHasErrors([
            'door_guest_ids' => __('Each door link must belong to a selected member of this committee.'),
        ]);
});
