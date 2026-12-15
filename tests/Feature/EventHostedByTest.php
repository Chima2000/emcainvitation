<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('the hosted by credit is off unless the host turns it on', function () {
    $event = Event::factory()->create(['host_name' => 'Augustino', 'show_hosted_by' => false]);

    expect($event->cardHostedBy())->toBeNull();

    $event->update(['show_hosted_by' => true]);

    expect($event->fresh()->cardHostedBy())->toBe('Augustino');
});

test('the hosted by credit names the host and partner, or the company', function () {
    $couple = Event::factory()->create([
        'host_name' => 'Augustino',
        'partner_name' => 'Juma',
        'show_hosted_by' => true,
    ]);
    $company = Event::factory()->create([
        'host_name' => 'Upendo Foundation',
        'host_name_is_organization' => true,
        'partner_name' => null,
        'show_hosted_by' => true,
    ]);

    expect($couple->cardHostedBy())->toBe('Augustino & Juma')
        ->and($company->cardHostedBy())->toBe('Upendo Foundation');
});

test('the hosted by credit is skipped when the same names are already the inviting line', function () {
    $event = Event::factory()->create([
        'host_name' => 'Augustino',
        'hosts_line' => 'augustino',
        'show_hosted_by' => true,
    ]);

    expect($event->cardHostedBy())->toBeNull();
});

test('the account host moves from the inviting line to the credit when hosted by is on', function () {
    $event = Event::factory()->create(['host_name' => 'Augustino', 'hosts_line' => null, 'show_hosted_by' => false]);

    expect($event->cardHostsLabel())->toBe('Augustino');

    $event->update(['show_hosted_by' => true]);

    expect($event->fresh()->cardHostsLabel())->toBe('')
        ->and($event->fresh()->cardHostedBy())->toBe('Augustino');

    $event->update(['hosts_line' => 'Familia ya Msaky']);

    expect($event->fresh()->cardHostsLabel())->toBe('Familia ya Msaky')
        ->and($event->fresh()->cardHostedBy())->toBe('Augustino');
});

test('the guest card prints the hosted by credit only when it is on', function () {
    $event = Event::factory()->create(['host_name' => 'Augustino', 'show_hosted_by' => true]);
    $guest = Guest::factory()->for($event)->create();
    $credit = __('Hosted by :names', ['names' => 'Augustino']);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee($credit);

    $event->update(['show_hosted_by' => false]);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee($credit);
});

test('the create form offers the hosted by switch and stores the choice', function () {
    $host = User::factory()->create(['name' => 'Account Owner']);

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('name="show_hosted_by"', false);

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Credit check',
            'intent' => 'draft',
            'host_name' => $host->name,
            'type' => 'birthday',
            'show_hosted_by' => '1',
        ])
        ->assertSessionHasNoErrors('createEvent');

    expect($host->events()->sole()->show_hosted_by)->toBeTrue();
});
