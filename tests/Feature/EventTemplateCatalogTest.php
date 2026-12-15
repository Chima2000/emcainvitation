<?php

use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CardTextSlots;

/**
 * @return array<string, mixed>
 */
function catalogTemplateFingerprint(InvitationTemplate $template): array
{
    return collect($template->fresh()->getAttributes())
        ->except(['updated_at', 'created_at'])
        ->all();
}

test('create wizard step 2 explains event-only design handoff', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee(__('Pick a catalog card or one of your cards. The master template stays unchanged — edits you make later apply only to this event.'), false)
        ->assertSee('data-template-change-confirm', false)
        ->assertSee(__('Template and design'));
});

test('design editor warns that catalog masters stay untouched', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'card_design' => ['accent' => '#112233'],
    ]);

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee('data-has-custom-design="1"', false)
        ->assertSee('data-template-change-confirm', false)
        ->assertSee(__('Catalog masters stay untouched'), false);
});

test('selecting and customizing a catalog template leaves the master row unchanged', function () {
    $catalog = InvitationTemplate::factory()->create([
        'user_id' => null,
        'name' => 'Catalog Gold',
        'paper' => '#fffaf0',
        'ink' => '#1a1a1a',
        'accent' => '#b8860b',
        'default_headline' => 'Karibu',
        'default_message' => 'Tafadhali fika mapema.',
    ]);
    $before = catalogTemplateFingerprint($catalog);
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Harusi ya Fatuma',
            'type' => 'wedding',
            'intent' => 'draft',
            'host_name' => $host->name,
            'venue' => 'Arusha',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'invitation_template_id' => $catalog->id,
        ])
        ->assertSessionHasNoErrors('createEvent')
        ->assertRedirect();

    $event = $host->events()->sole();
    expect($event->invitation_template_id)->toBe($catalog->id)
        ->and(catalogTemplateFingerprint($catalog))->toBe($before);

    $slots = CardTextSlots::defaults();
    $slots['headline'] = ['top' => 12.0, 'left' => 10.0, 'width' => 80.0, 'align' => 'center'];

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $catalog, [
            'paper' => '#ffffff',
            'accent' => '#940000',
            'text_slots' => $slots,
        ]))
        ->assertSessionHasNoErrors();

    $event->refresh();

    expect($event->card_design)->toMatchArray([
        'paper' => '#ffffff',
        'accent' => '#940000',
    ])
        ->and((float) ($event->card_design['text_slots']['headline']['top'] ?? 0))->toBe(12.0)
        ->and($event->hasCustomCardDesign())->toBeTrue()
        ->and(catalogTemplateFingerprint($catalog))->toBe($before)
        ->and($catalog->fresh()->paper)->toBe('#fffaf0')
        ->and($catalog->fresh()->accent)->toBe('#b8860b');
});

test('use template clears event custom design without mutating the catalog', function () {
    $first = InvitationTemplate::factory()->create([
        'user_id' => null,
        'name' => 'First Catalog',
        'accent' => '#111111',
    ]);
    $second = InvitationTemplate::factory()->create([
        'user_id' => null,
        'name' => 'Second Catalog',
        'accent' => '#222222',
    ]);
    $beforeSecond = catalogTemplateFingerprint($second);
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $first->id,
        'card_design' => [
            'accent' => '#abcdef',
            'text_slots' => CardTextSlots::forEditor([
                'headline' => ['top' => 5.0, 'left' => 5.0, 'width' => 90.0, 'align' => 'left'],
            ]),
        ],
    ]);

    expect($event->hasCustomCardDesign())->toBeTrue();

    $this->actingAs($host)
        ->get(route('template-library.index', ['event' => $event]))
        ->assertOk()
        ->assertSee('data-emca-confirm="'.e(__('Replace the card on this invitation? Custom colours, layout, and text positions will be cleared.')).'"', false);

    $this->actingAs($host)
        ->post(route('events.design.use-template', $event), [
            'invitation_template_id' => $second->id,
        ])
        ->assertRedirect(route('events.design.edit', $event));

    $event->refresh();

    expect($event->invitation_template_id)->toBe($second->id)
        ->and($event->card_design)->not->toHaveKey('accent')
        ->and($event->hasCustomCardDesign())->toBeFalse()
        ->and(catalogTemplateFingerprint($second))->toBe($beforeSecond);
});

test('opening a host card via GET does not silently replace a customized invitation', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'My Canva Card',
        'category' => 'wedding',
    ]);
    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => null,
        'card_design' => ['accent' => '#010101'],
    ]);

    $this->actingAs($host)
        ->get(route('template-library.cards.edit', ['template' => $card, 'event' => $event->getRouteKey()]))
        ->assertRedirect(route('template-library.index', [
            'event' => $event->getRouteKey(),
            'mine' => 1,
        ]));

    expect($event->fresh()->invitation_template_id)->toBeNull()
        ->and($event->fresh()->card_design['accent'] ?? null)->toBe('#010101');
});
