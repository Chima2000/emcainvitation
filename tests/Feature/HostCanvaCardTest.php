<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CardTextSlots;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    config([
        'services.canva.client_id' => 'canva-client',
        'services.canva.client_secret' => 'canva-secret',
        'services.canva.redirect_uri' => 'http://127.0.0.1:3001/auth/canva/callback',
        'services.canva.return_navigation' => false,
    ]);
});

test('a host can cancel pending canva artwork without saving a template', function () {
    $path = 'canva-imports/host-discard.png';
    Storage::disk('public')->put($path, 'png-bytes');

    $host = User::factory()->create([
        'canva_background_path' => $path,
        'canva_design_id' => 'DAFDISC1',
    ]);

    $this->actingAs($host)
        ->get(route('template-library.index'))
        ->assertOk()
        ->assertSee(__('You have Canva artwork ready to save into your templates.'))
        ->assertSee(__('Cancel'));

    $this->actingAs($host)
        ->from(route('template-library.index'))
        ->delete(route('template-library.canva.discard'))
        ->assertRedirect(route('template-library.index'))
        ->assertSessionHas('status');

    $host->refresh();

    expect($host->canva_background_path)->toBeNull()
        ->and($host->canva_design_id)->toBe('DAFDISC1');

    Storage::disk('public')->assertMissing($path);

    $this->actingAs($host)
        ->get(route('template-library.index'))
        ->assertOk()
        ->assertDontSee(__('You have Canva artwork ready to save into your templates.'));
});

test('a host saves canva artwork into a categorized template card', function () {
    Http::fake([
        'https://api.canva.com/rest/v1/exports' => Http::response([
            'job' => ['id' => 'export-save', 'status' => 'success', 'urls' => ['https://export.test/host.png']],
        ]),
        'https://export.test/host.png' => Http::response('png-bytes', 200),
    ]);

    $host = User::factory()->create([
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
        'canva_design_id' => 'DAFHOST1',
    ]);

    $this->actingAs($host)
        ->post(route('canva.library.import'))
        ->assertRedirect(route('template-library.canva.create'));

    $host->refresh();
    expect($host->canva_background_path)->not->toBeNull();
    Storage::disk('public')->assertExists($host->canva_background_path);

    $response = $this->actingAs($host)
        ->post(route('template-library.canva.store'), [
            'name' => 'Garden Canva',
            'category' => 'wedding',
        ]);

    $card = InvitationTemplate::query()->where('name', 'Garden Canva')->sole();

    $response->assertRedirect(route('template-library.cards.edit', $card));

    expect($card->user_id)->toBe($host->id)
        ->and($card->category?->slug)->toBe('wedding')
        ->and($card->isHostCard())->toBeTrue()
        ->and($card->background_path)->not->toBeNull()
        ->and($card->canva_design_id)->toBe('DAFHOST1');

    $this->actingAs($host)
        ->get(route('template-library.index', ['category' => 'wedding']))
        ->assertOk()
        ->assertSee('Garden Canva')
        ->assertSee(__('My card'))
        ->assertSee(__('My Canva cards'))
        ->assertSee(__('Edit saved card'));
});

test('another host cannot see a private canva card in the library', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    InvitationTemplate::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Private Canva',
        'category' => 'birthday',
        'background_path' => 'card-backgrounds/hosts/1/x.png',
    ]);

    $this->actingAs($other)
        ->get(route('template-library.index'))
        ->assertOk()
        ->assertDontSee('Private Canva');

    $this->get(route('templates.index'))
        ->assertOk()
        ->assertDontSee('Private Canva');
});

test('a super admin sees a host canva card as a sample and can publish it to the catalog', function () {
    Storage::fake('public');
    $host = User::factory()->create(['name' => 'Neema Host']);
    $admin = User::factory()->superAdmin()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Garden Private',
        'category' => 'wedding',
        'motif' => 'Canva',
        'description' => 'Designed in Canva and saved in your template library.',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/garden.png',
        'canva_design_id' => 'DAFPRIV1',
        'default_headline' => null,
        'default_message' => null,
    ]);
    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $this->actingAs($admin)
        ->get(route('admin.templates.index'))
        ->assertOk()
        ->assertSee('Garden Private')
        ->assertSee(__('From a host'))
        ->assertSee(__('Edit & publish'))
        ->assertSee(__('Our families'))
        ->assertSee(__('Amina & Juma'))
        ->assertDontSee('Neema Host');

    $this->actingAs($admin)
        ->put(route('admin.templates.update', $card), [
            'name' => 'Garden Shared',
            'category' => 'wedding',
            'price' => 0,
            'host_only' => false,
            'paper' => '#faf7f7',
            'ink' => '#16171a',
            'accent' => '#940000',
            'font' => 'playfair',
            'layout' => 'classic',
            'default_headline' => 'You are invited',
            'default_message' => '',
            'motif' => 'Canva garden',
            'description' => 'Shared garden card from Canva.',
        ])
        ->assertRedirect(route('admin.templates.index'))
        ->assertSessionHas('status');

    $card->refresh();

    expect($card->user_id)->toBeNull()
        ->and($card->name)->toBe('Garden Shared')
        ->and($card->isHostCard())->toBeFalse();

    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('template-library.index'))
        ->assertOk()
        ->assertSee('Garden Shared')
        ->assertDontSee(__('My card'));
});

test('the public templates page hides host canva cards', function () {
    InvitationTemplate::factory()->create([
        'user_id' => User::factory(),
        'name' => 'Hidden Host Card',
        'category' => 'wedding',
    ]);

    $this->get(route('templates.index'))
        ->assertOk()
        ->assertDontSee('Hidden Host Card');
});

test('a host can apply a saved canva card and re-edit colours locally', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Local Edit Card',
        'category' => 'wedding',
        'paper' => '#faf7f7',
        'ink' => '#16171a',
        'accent' => '#940000',
        'canva_design_id' => 'DAFLOCAL1',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/card.png',
    ]);

    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $card->id,
    ]);

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee('Local Edit Card')
        ->assertSee(__('My card'))
        ->assertSee(__('These stay on this invitation even if you refresh the picture in Canva.'));

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $card, [
            'paper' => '#fff8f0',
            'ink' => '#16171a',
            'accent' => '#b8860b',
            'headline' => 'Welcome friends',
        ]))
        ->assertRedirect(route('events.design.edit', $event));

    $event->refresh();

    expect($event->invitation_template_id)->toBe($card->id)
        ->and($event->headline)->toBe('Welcome friends')
        ->and($event->card_design['paper'] ?? null)->toBe('#fff8f0')
        ->and($event->card_design['accent'] ?? null)->toBe('#b8860b')
        ->and($event->card_design)->not->toHaveKey('canva_design_id')
        ->and($card->fresh()->canva_design_id)->toBe('DAFLOCAL1');
});

test('use this card puts the canva artwork into the create event preview data', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Garden Canva Live',
        'category' => 'wedding',
        'canva_design_id' => 'DAFLIVE1',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/live.png',
    ]);

    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $this->actingAs($host)
        ->get(route('template-library.index'))
        ->assertOk()
        ->assertSee('data-emca-fill', false)
        ->assertSee('invitation_template_id', false)
        ->assertSee((string) $card->id);

    $create = $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('data-preview-templates', false)
        ->assertSee('Garden Canva Live')
        ->assertSee(__('My card'));

    $html = $create->getContent();
    $background = '/storage/card-backgrounds/hosts/'.$host->id.'/live.png';

    expect($html)
        ->toContain('canva')
        ->toContain(str_replace('/', '\/', $background));
});

test('a saved canva card shows full-bleed on the live guest invitation', function () {
    $host = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Preview Canva',
        'category' => 'wedding',
        'canva_design_id' => 'DAFPREVIEW1',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/preview.png',
    ]);

    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $card->id,
    ]);
    $guest = Guest::factory()->for($event)->create();

    expect($event->cardDesign()['scene'])->toBe('canva')
        ->and($event->cardDesign()['background_url'])->toContain('/storage/card-backgrounds/hosts/');

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card--placed', false)
        ->assertSee('--jp-bg: url(\''.$event->cardDesign()['background_url'].'\')', false)
        ->assertSee('top:'.CardTextSlots::defaults()['headline']['top'].'%', false);
});

test('a host cannot use another host canva card on an event', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $card = InvitationTemplate::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Not Yours',
        'category' => 'wedding',
    ]);
    $event = Event::factory()->for($other)->create();

    $this->actingAs($other)
        ->from(route('events.design.edit', $event))
        ->put(route('events.design.update', $event), invitationDesignForm($event, $card))
        ->assertRedirect(route('events.design.edit', $event))
        ->assertSessionHasErrors('invitation_template_id');
});

test('pick from my templates returns use this card to the event design page', function () {
    Storage::fake('public');
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'Harusi ya Neema']);
    $card = InvitationTemplate::factory()->create([
        'user_id' => $host->id,
        'name' => 'Garden Pick',
        'category' => 'wedding',
        'canva_design_id' => 'DAFPICK1',
        'background_path' => 'card-backgrounds/hosts/'.$host->id.'/pick.png',
        'text_slots' => CardTextSlots::defaults(),
    ]);
    Storage::disk('public')->put($card->background_path, 'png-bytes');

    $picker = $this->actingAs($host)
        ->get(route('template-library.index', ['event' => $event->id, 'mine' => 1]))
        ->assertOk()
        ->assertSee('Garden Pick')
        ->assertSee(__('My Canva cards'))
        ->assertSee(route('events.design.use-template', $event), false)
        ->assertSee(__('Use on this invitation'))
        ->assertSee('Harusi ya Neema');

    expect($picker->getContent())
        ->toContain('action="'.route('events.design.use-template', $event).'"')
        ->toContain('name="invitation_template_id" value="'.$card->id.'"')
        ->not->toContain(__('Edit saved card'));

    $this->actingAs($host)
        ->post(route('events.design.use-template', $event), [
            'invitation_template_id' => $card->id,
        ])
        ->assertRedirect(route('events.design.edit', $event));

    $event->refresh();

    expect($event->invitation_template_id)->toBe($card->id)
        ->and((float) ($event->card_design['text_slots']['headline']['top'] ?? 0))->toBe(CardTextSlots::defaults()['headline']['top'])
        ->and((float) ($event->cardDesign()['text_slots']['headline']['top'] ?? 0))->toBe(CardTextSlots::defaults()['headline']['top']);
});

test('browse all cards from the invitation editor shows catalog and returns to editing', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'Harusi ya Neema']);
    $catalog = InvitationTemplate::factory()->create([
        'user_id' => null,
        'name' => 'Catalog Bloom',
        'category' => 'wedding',
    ]);

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee(__('Browse all cards'))
        ->assertSee(route('template-library.index', ['event' => $event->id]), false);

    $picker = $this->actingAs($host)
        ->get(route('template-library.index', ['event' => $event->id]))
        ->assertOk()
        ->assertSee('Catalog Bloom')
        ->assertSee(__('Back to edit invitation'))
        ->assertSee(__('Use on this invitation'));

    expect($picker->getContent())
        ->toContain('action="'.route('events.design.use-template', $event).'"')
        ->toContain('name="invitation_template_id" value="'.$catalog->id.'"');

    $this->actingAs($host)
        ->post(route('events.design.use-template', $event), [
            'invitation_template_id' => $catalog->id,
        ])
        ->assertRedirect(route('events.design.edit', $event));

    expect($event->fresh()->invitation_template_id)->toBe($catalog->id);
});
