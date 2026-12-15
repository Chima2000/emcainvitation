<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Models\User;

test('a host can type the event type shown on the invitation card', function () {
    $template = InvitationTemplate::factory()->create([
        'name' => 'Garden Gold',
        'category' => 'anniversary',
    ]);
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $template->id,
        'type' => 'anniversary',
        'kicker' => null,
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee(__('Event type on the card'))
        ->assertSee('name="kicker"', false);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'kicker' => 'Silver Jubilee',
        ]))
        ->assertRedirect(route('events.design.edit', $event))
        ->assertSessionHasNoErrors();

    expect($event->fresh()->kicker)->toBe('Silver Jubilee')
        ->and($event->fresh()->cardKicker())->toBe('Silver Jubilee');

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('Silver Jubilee')
        ->assertDontSee($template->category->label());
});

test('an empty card event type stays empty instead of borrowing the category name', function () {
    $template = InvitationTemplate::factory()->create([
        'category' => 'wedding',
    ]);
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $template->id,
        'type' => 'wedding',
        'kicker' => 'Custom line',
    ]);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'kicker' => '',
        ]))
        ->assertSessionHasNoErrors();

    $event->refresh();

    expect($event->kicker)->toBeNull()
        ->and($event->cardKicker())->toBe('');

    $guest = Guest::factory()->for($event)->create();

    $html = $this->get(route('invitations.show', $guest->token))->assertOk()->getContent();

    expect($html)->toMatch('/<p[^>]*data-card-field="kicker"[^>]*\shidden[^>]*><\/p>/');
});
