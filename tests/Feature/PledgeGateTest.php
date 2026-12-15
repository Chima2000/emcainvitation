<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\Pledge;
use App\Models\PledgeTier;
use App\Models\User;
use App\PledgeStatus;
use Illuminate\Http\UploadedFile;

function pledgesEventFor(User $host, array $overrides = []): Event
{
    return Event::factory()->for($host)->published()->create(array_merge([
        'enabled_modules' => [
            'check_in' => true,
            'committees' => false,
            'messages' => true,
            'pledges' => true,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ], $overrides));
}

test('gated join withholds the invitation card until the host marks Received', function () {
    fakeSmsGateway();

    $host = User::factory()->create(['phone' => '0711000000']);
    $event = pledgesEventFor($host);
    $tier = PledgeTier::factory()->for($event)->create([
        'label' => 'VIP table',
        'amount' => 100000,
    ]);

    $this->get(route('events.register.show', $event->registration_token))
        ->assertOk()
        ->assertSee(__('Contribution'))
        ->assertDontSee(__('Optional pledge'));

    $this->post(route('events.register.store', $event->registration_token), [
        'name' => 'Asha Mushi',
        'phone' => '0712345678',
        'pledge_tier_id' => $tier->id,
    ])->assertRedirect();

    $guest = Guest::query()->where('event_id', $event->id)->where('name', 'Asha Mushi')->first();

    expect($guest)->not->toBeNull()
        ->and($guest->card_issued_at)->toBeNull()
        ->and($guest->claim_token)->not->toBeNull();

    $this->get(route('invitations.show', $guest->token))->assertNotFound();

    $pledge = $event->pledges()->where('guest_id', $guest->id)->first();

    expect($pledge)->not->toBeNull()
        ->and($pledge->amount)->toBe(100000)
        ->and($pledge->status)->toBe(PledgeStatus::Pending);

    $this->post(route('events.pledge-claim.paid', $guest->claim_token), [
        'confirm' => '1',
    ])->assertRedirect(route('events.pledge-claim.show', $guest->claim_token));

    expect($pledge->fresh()->guest_reported_paid_at)->not->toBeNull();

    $this->actingAs($host)
        ->patch(route('events.pledges.update', [$event, $pledge]), [
            'status' => PledgeStatus::Received->value,
        ])
        ->assertRedirect(route('events.pledges.index', $event));

    $guest->refresh();

    expect($guest->cardIsIssued())->toBeTrue();

    $this->get(route('invitations.show', $guest->token))->assertOk();
});

test('host can add contribution tiers and add a gated guest', function () {
    $host = User::factory()->create();
    $event = pledgesEventFor($host);

    $this->actingAs($host)
        ->post(route('events.pledge-tiers.store', $event), [
            'label' => 'Family table',
            'amount' => '75,000',
        ])
        ->assertRedirect(route('events.pledges.index', $event));

    $tier = $event->pledgeTiers()->first();

    expect($tier)->not->toBeNull()
        ->and($tier->amount)->toBe(75000);

    $this->actingAs($host)
        ->post(route('events.guests.store', $event), [
            'name' => 'Baraka Juma',
            'party_size' => 1,
            'pledge_tier_id' => $tier->id,
        ])
        ->assertRedirect(route('events.guests.index', $event));

    $guest = Guest::query()->where('event_id', $event->id)->where('name', 'Baraka Juma')->first();

    expect($guest->cardIsIssued())->toBeFalse()
        ->and($event->pledges()->where('guest_id', $guest->id)->value('amount'))->toBe(75000);
});

test('another host cannot manage pledge tiers', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $event = pledgesEventFor($owner);

    $this->actingAs($other)
        ->post(route('events.pledge-tiers.store', $event), [
            'label' => 'VIP',
            'amount' => 50000,
        ])
        ->assertNotFound();
});

test('creating a received pledge for an awaiting guest issues the card', function () {
    $host = User::factory()->create();
    $event = pledgesEventFor($host);
    $guest = Guest::factory()->for($event)->awaitingCard()->create();

    $this->actingAs($host)
        ->post(route('events.pledges.store', $event), [
            'guest_id' => $guest->id,
            'donor_name' => $guest->name,
            'amount' => 20000,
            'status' => PledgeStatus::Received->value,
        ])
        ->assertRedirect(route('events.pledges.index', $event));

    expect($guest->fresh()->cardIsIssued())->toBeTrue();
});

test('report paid notifies the host once', function () {
    fakeSmsGateway();

    $host = User::factory()->create(['phone' => '0711999888']);
    $event = pledgesEventFor($host);
    $guest = Guest::factory()->for($event)->awaitingCard()->create(['name' => 'Neema']);
    $pledge = Pledge::factory()->for($event)->create([
        'guest_id' => $guest->id,
        'donor_name' => $guest->name,
        'amount' => 30000,
        'status' => PledgeStatus::Pending,
    ]);

    $this->post(route('events.pledge-claim.paid', $guest->claim_token), ['confirm' => '1'])
        ->assertRedirect();

    $this->post(route('events.pledge-claim.paid', $guest->claim_token), ['confirm' => '1'])
        ->assertRedirect();

    expect($pledge->fresh()->guest_reported_paid_at)->not->toBeNull();
});

test('CSV import assigns a contribution tier and withholds the card', function () {
    $host = User::factory()->create();
    $event = pledgesEventFor($host);
    PledgeTier::factory()->for($event)->create(['label' => 'VIP table', 'amount' => 100000]);
    PledgeTier::factory()->for($event)->create(['label' => 'Standard', 'amount' => 50000]);

    $template = $this->actingAs($host)->get(route('events.guests.template', $event));
    $template->assertOk();
    expect($template->streamedContent())->toContain('pledge_tier');

    $this->actingAs($host)
        ->post(route('events.guests.import', $event), [
            'file' => UploadedFile::fake()->createWithContent(
                'guests.csv',
                "name,phone,pledge_tier\nAsha Mushi,0712345678,VIP table\nBaraka Juma,0722000000,50000\n",
            ),
        ])
        ->assertRedirect(route('events.guests.index', $event));

    $asha = Guest::query()->where('event_id', $event->id)->where('name', 'Asha Mushi')->first();
    $baraka = Guest::query()->where('event_id', $event->id)->where('name', 'Baraka Juma')->first();

    expect($asha)->not->toBeNull()
        ->and($asha->cardIsIssued())->toBeFalse()
        ->and($event->pledges()->where('guest_id', $asha->id)->value('amount'))->toBe(100000)
        ->and($baraka->cardIsIssued())->toBeFalse()
        ->and($event->pledges()->where('guest_id', $baraka->id)->value('amount'))->toBe(50000);
});

test('CSV import rejects unknown contribution levels when tiers exist', function () {
    $host = User::factory()->create();
    $event = pledgesEventFor($host);
    PledgeTier::factory()->for($event)->create(['label' => 'VIP table', 'amount' => 100000]);

    $this->actingAs($host)
        ->post(route('events.guests.import', $event), [
            'file' => UploadedFile::fake()->createWithContent(
                'guests.csv',
                "name,phone,pledge_tier\nAsha Mushi,0712345678,Unknown\n",
            ),
        ])
        ->assertRedirect(route('events.guests.index', $event))
        ->assertSessionHas('import_errors');

    expect($event->guests()->count())->toBe(0);
});
