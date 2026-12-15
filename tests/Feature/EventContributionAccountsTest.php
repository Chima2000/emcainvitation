<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\Pledge;
use App\Models\PledgeTier;
use App\Models\User;
use App\PledgeStatus;

test('a host can save contribution payment accounts for guests', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create([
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

    $this->actingAs($host)
        ->put(route('events.contribution-accounts.update', $event), [
            'contribution_pay_accounts' => [
                'mpesa' => 'Lipa 5299 123 456',
                'crdb' => 'CRDB 0150123456789',
                'nmb' => '',
                'halopesa' => '  ',
            ],
        ])
        ->assertRedirect(route('events.pledges.index', $event));

    expect($event->fresh()->contribution_pay_accounts)->toBe([
        'mpesa' => 'Lipa 5299 123 456',
        'crdb' => 'CRDB 0150123456789',
    ]);
});

test('claim page shows host payment accounts', function () {
    $host = User::factory()->create(['phone' => '0711000000']);
    $event = Event::factory()->for($host)->published()->create([
        'enabled_modules' => [
            'check_in' => true,
            'committees' => false,
            'messages' => true,
            'pledges' => true,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
        'contribution_pay_accounts' => [
            'mpesa' => 'Lipa 5299 123 456',
            'airtel_money' => 'Airtel 789123',
        ],
    ]);
    $tier = PledgeTier::factory()->for($event)->create(['amount' => 50000]);
    $guest = Guest::factory()->for($event)->awaitingCard()->create();
    Pledge::factory()->for($event)->create([
        'guest_id' => $guest->id,
        'pledge_tier_id' => $tier->id,
        'donor_name' => $guest->name,
        'amount' => 50000,
        'status' => PledgeStatus::Pending,
    ]);

    $this->get(route('events.pledge-claim.show', $guest->claim_token))
        ->assertOk()
        ->assertSee('Lipa 5299 123 456')
        ->assertSee('Airtel 789123')
        ->assertSee(__('M-Pesa (Vodacom)'));
});

test('another host cannot update contribution accounts', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($owner)->create([
        'enabled_modules' => [
            'check_in' => false,
            'committees' => false,
            'messages' => false,
            'pledges' => true,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($other)
        ->put(route('events.contribution-accounts.update', $event), [
            'contribution_pay_accounts' => ['mpesa' => 'Hacked'],
        ])
        ->assertNotFound();
});
