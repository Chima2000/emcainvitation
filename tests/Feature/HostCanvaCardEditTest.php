<?php

use App\CardFont;
use App\CardLayout;
use App\Models\Event;
use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CardTextSlots;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('a host edits wording and colours on their canva card', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Garden Canva',
        'category' => 'wedding',
        'paper' => '#faf7f7',
        'ink' => '#16171a',
        'accent' => '#940000',
        'font' => CardFont::Playfair,
        'layout' => CardLayout::Classic,
        'canva_design_id' => 'DAFEDIT1',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/edit.png',
    ]);

    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $this->actingAs($host)
        ->get(route('template-library.cards.edit', $card))
        ->assertOk()
        ->assertSee(__('Edit saved card'))
        ->assertSee(__('Live invitation preview'))
        ->assertDontSee(__('Text positions'))
        ->assertSee(__('Reset positions'))
        ->assertSee(__('Drag text blocks on the preview to move them.'))
        ->assertSee('jp-card--placed', false)
        ->assertSee('data-host-card-slot-tools', false)
        ->assertSee('data-host-card-reset-slots', false)
        ->assertDontSee(__('Top %'))
        ->assertDontSee('id="host-card-slot-top"', false);

    $slots = CardTextSlots::defaults();
    $slots['headline'] = ['top' => 70.0, 'left' => 12.0, 'width' => 76.0, 'align' => 'left'];

    $this->actingAs($host)
        ->put(route('template-library.cards.update', $card), [
            'name' => 'Sunset Canva',
            'category' => 'wedding',
            'default_headline' => 'Karibu sana',
            'default_message' => 'Tafadhali thibitisha mapema.',
            'paper' => '#FFF8F0',
            'ink' => '#1A1A1A',
            'accent' => '#B8860B',
            'font' => CardFont::GreatVibes->value,
            'layout' => CardLayout::Elegant->value,
            'text_slots' => $slots,
        ])
        ->assertRedirect(route('template-library.cards.edit', $card));

    $card->refresh();

    expect($card->name)->toBe('Sunset Canva')
        ->and($card->default_headline)->toBe('Karibu sana')
        ->and($card->default_message)->toBe('Tafadhali thibitisha mapema.')
        ->and($card->paper)->toBe('#fff8f0')
        ->and($card->ink)->toBe('#1a1a1a')
        ->and($card->accent)->toBe('#b8860b')
        ->and($card->font)->toBe(CardFont::GreatVibes)
        ->and($card->layout)->toBe(CardLayout::Elegant)
        ->and($card->textSlots()['headline']['align'] ?? null)->toBe('left')
        ->and($card->textSlots()['headline']['top'] ?? null)->toBe(70.0);

    $guest = Guest::factory()->for(
        Event::factory()->for($host)->create(['invitation_template_id' => $card->id])
    )->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card--placed', false)
        ->assertSee('top:70%', false)
        ->assertSee('text-align:left', false);
});

test('editing a host card for an event opens the invitation designer instead', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Shared Slots',
        'category' => 'wedding',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/shared.png',
        'text_slots' => CardTextSlots::defaults(),
    ]);
    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $slots = CardTextSlots::defaults();
    $slots['details'] = ['top' => 70.0, 'left' => 12.0, 'width' => 76.0, 'align' => 'center'];
    $card->update(['text_slots' => $slots]);

    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => null,
        'card_design' => null,
    ]);

    $this->actingAs($host)
        ->get(route('template-library.cards.edit', ['template' => $card, 'event' => $event->id]))
        ->assertRedirect(route('events.design.edit', $event));

    $event->refresh();

    expect($event->invitation_template_id)->toBe($card->id)
        ->and((float) ($event->card_design['text_slots']['details']['top'] ?? 0))->toBe(70.0);
});

test('text positions saved on event design stay on the invitation', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Event Owned Slots',
        'category' => 'wedding',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/owned.png',
        'text_slots' => CardTextSlots::defaults(),
    ]);
    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $card->id,
        'card_design' => null,
    ]);

    $slots = CardTextSlots::defaults();
    $slots['message'] = ['top' => 55.0, 'left' => 10.0, 'width' => 80.0, 'align' => 'center'];
    $slots['details'] = ['top' => 70.0, 'left' => 12.0, 'width' => 76.0, 'align' => 'center'];

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $card, [
            'text_slots' => $slots,
        ]))
        ->assertRedirect(route('events.design.edit', $event));

    expect((float) ($event->fresh()->card_design['text_slots']['details']['top'] ?? 0))->toBe(70.0)
        ->and((float) ($card->fresh()->textSlots()['details']['top'] ?? 0))->toBe(CardTextSlots::defaults()['details']['top']);
});

test('arranging text on the invitation designer shows for guests', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Garden Live',
        'category' => 'wedding',
        'paper' => '#faf7f7',
        'ink' => '#16171a',
        'accent' => '#940000',
        'font' => CardFont::Playfair,
        'layout' => CardLayout::Classic,
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/live.png',
        'text_slots' => CardTextSlots::defaults(),
    ]);
    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $card->id,
        'headline' => 'Karibu kwenye bustani',
        'message' => 'Vaa kijani kibichi.',
        'card_design' => null,
    ]);
    $guest = Guest::factory()->for($event)->create();

    $slots = CardTextSlots::defaults();
    $slots['headline'] = ['top' => 62.0, 'left' => 10.0, 'width' => 80.0, 'align' => 'right'];

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $card, [
            'paper' => '#FFF8F0',
            'ink' => '#1A1A1A',
            'accent' => '#2E7D32',
            'font' => CardFont::GreatVibes->value,
            'layout' => CardLayout::Elegant->value,
            'headline' => 'Karibu kwenye bustani',
            'message' => 'Vaa kijani kibichi.',
            'text_slots' => $slots,
        ]))
        ->assertRedirect(route('events.design.edit', $event));

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee('Karibu kwenye bustani')
        ->assertSee('Vaa kijani kibichi.')
        ->assertSee('--jp-accent: #2e7d32', false)
        ->assertSee('jp-card--elegant', false)
        ->assertSee('top:62%', false)
        ->assertSee('text-align:right', false);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('Karibu kwenye bustani')
        ->assertSee('Vaa kijani kibichi.')
        ->assertSee('--jp-accent: #2e7d32', false)
        ->assertSee('top:62%', false)
        ->assertSee('text-align:right', false);
});

test('a host can delete their canva card', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Delete Me',
        'category' => 'wedding',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/delete-me.png',
    ]);

    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $this->actingAs($host)
        ->delete(route('template-library.cards.destroy', $card))
        ->assertRedirect(route('template-library.index', ['category' => 'wedding']));

    expect(InvitationTemplate::query()->find($card->id))->toBeNull();
    Storage::disk('public')->assertMissing('card-backgrounds/hosts/'.$host->id.'/delete-me.png');
});

test('another host cannot delete a private canva card', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Keep Me',
        'category' => 'wedding',
    ]);

    $this->actingAs($other)
        ->delete(route('template-library.cards.destroy', $card))
        ->assertNotFound();

    expect(InvitationTemplate::query()->find($card->id))->not->toBeNull();
});

test('another host cannot edit a private canva card', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Private Edit',
        'category' => 'wedding',
    ]);

    $this->actingAs($other)
        ->get(route('template-library.cards.edit', $card))
        ->assertNotFound();

    $this->actingAs($other)
        ->put(route('template-library.cards.update', $card), [
            'name' => 'Stolen',
            'category' => 'wedding',
            'default_headline' => null,
            'default_message' => null,
            'paper' => '#faf7f7',
            'ink' => '#16171a',
            'accent' => '#940000',
            'font' => CardFont::Playfair->value,
            'layout' => CardLayout::Classic->value,
        ])
        ->assertForbidden();
});
