<?php

use App\CardFont;
use App\CardLayout;
use App\Models\Event;
use App\Models\Guest;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CardTextSlots;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function harusiGoldTemplate(): InvitationTemplate
{
    return InvitationTemplate::factory()->create([
        'name' => 'Harusi Gold',
        'paper' => '#fffaf0',
        'ink' => '#1a1a1a',
        'accent' => '#b8860b',
        'font' => CardFont::Playfair,
        'layout' => CardLayout::Elegant,
        'default_headline' => 'Mnakaribishwa kwa furaha',
        'default_message' => 'Tafadhali thibitisha mapema.',
    ]);
}

test('edit event redirects into the merged invitation editor', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->get(route('events.edit', $event))
        ->assertRedirect(route('events.design.edit', $event));

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(__('Edit invitation'))
        ->assertDontSee(__('Design the card'))
        ->assertDontSee(__('Edit event'));
});

test('an event on a template shows the template look and default wording to guests', function () {
    $template = harusiGoldTemplate();
    $event = Event::factory()->for(User::factory())->create(['invitation_template_id' => $template->id, 'headline' => null, 'message' => null]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card--elegant', false)
        ->assertSee('jp-card--placed', false)
        ->assertSee('--jp-accent: #b8860b', false)
        ->assertSee('top:'.CardTextSlots::defaults()['details']['top'].'%', false)
        ->assertSee('Mnakaribishwa kwa furaha')
        ->assertSee('Tafadhali thibitisha mapema.');
});

test('the card number and QR sit in a fixed spot at the bottom, not in a draggable text slot', function () {
    $template = harusiGoldTemplate();
    $event = Event::factory()->for(User::factory())->create([
        'invitation_template_id' => $template->id,
        'card_design' => ['text_slots' => ['footer' => ['top' => 10, 'left' => 5, 'width' => 40, 'align' => 'left']]],
    ]);
    $guest = Guest::factory()->for($event)->create();

    expect(CardTextSlots::Keys)->not->toContain('footer')
        ->and(CardTextSlots::defaults())->not->toHaveKey('footer')
        ->and(CardTextSlots::normalize(['footer' => ['top' => 10, 'left' => 5, 'width' => 40, 'align' => 'left']]))->toBeNull();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-card-footer', false)
        ->assertSee('data-qr="'.route('invitations.show', $guest->token).'"', false)
        ->assertSee($guest->serial)
        ->assertDontSee('data-card-slot="footer"', false);
});

test('a catalog headline is shown in the page language until the host writes their own', function () {
    $template = InvitationTemplate::factory()->create([
        'default_headline' => 'Together with our families',
        'default_message' => 'Join us as we celebrate our wedding. We look forward to sharing this special day with you.',
    ]);
    $event = Event::factory()->for(User::factory())->create([
        'invitation_template_id' => $template->id,
        'headline' => null,
        'message' => null,
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('Pamoja na familia zetu')
        ->assertSee('Jiunge nasi tunapoadhimisha harusi yetu. Tunatazamia kushiriki siku hii maalum nawe.');

    $event->update([
        'headline' => 'Karibu kwenye harusi',
        'message' => 'Tafadhali fika mapema sana',
    ]);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('Karibu kwenye harusi')
        ->assertSee('Tafadhali fika mapema sana')
        ->assertDontSee('Pamoja na familia zetu');
});

test('a host customises colours, font, layout, picture and words on top of a template', function () {
    Storage::fake('public');
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['invitation_template_id' => $template->id]);
    $guest = Guest::factory()->for($event)->create();
    $slots = CardTextSlots::defaults();
    $slots['headline'] = ['top' => 68.0, 'left' => 14.0, 'width' => 72.0, 'align' => 'right'];

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee('Harusi Gold')
        ->assertSee(__('Edit card in Canva'))
        ->assertSee(__('Event details'))
        ->assertSee(__('Artwork'))
        ->assertSee(__('Reset positions'))
        ->assertDontSee(__('Text positions'))
        ->assertSee('data-designer-slots', false)
        ->assertSee('data-template-picker', false)
        ->assertSee('data-template-hover-preview', false)
        ->assertSee('data-category-wording', false)
        ->assertSee('name="invite_line"', false)
        ->assertSee(__('Edit invitation'))
        ->assertSee('jp-card--placed', false)
        ->assertDontSee(__('View more'))
        ->assertSee('name="font"', false)
        ->assertSee('name="background"', false)
        ->assertSee(__('Intro video'))
        ->assertSee('name="intro_video"', false);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'accent' => '#2E7D32',
            'font' => CardFont::GreatVibes->value,
            'layout' => CardLayout::Modern->value,
            'headline' => 'Karibu kwenye harusi yetu',
            'message' => 'Mavazi ya kijani.',
            'background' => UploadedFile::fake()->image('couple.jpg', 800, 1100),
            'text_slots' => $slots,
        ]))
        ->assertRedirect(route('events.design.edit', $event))
        ->assertSessionHasNoErrors();

    $event->refresh();
    $backgroundPath = $event->card_design['background_path'];

    expect($event->card_design)->toMatchArray([
        'accent' => '#2e7d32',
        'font' => CardFont::GreatVibes->value,
        'layout' => CardLayout::Modern->value,
    ])
        ->and($event->card_design)->not->toHaveKeys(['paper', 'ink'])
        ->and($event->headline)->toBe('Karibu kwenye harusi yetu')
        ->and($event->card_design['text_slots']['headline']['align'] ?? null)->toBe('right')
        ->and($event->cardDesign()['text_slots']['headline']['top'] ?? null)->toBe(68.0);

    Storage::disk('public')->assertExists($backgroundPath);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card--placed', false)
        ->assertSee('jp-card--modern', false)
        ->assertSee('--jp-accent: #2e7d32', false)
        ->assertSee('--jp-paper: #fffaf0', false)
        ->assertSee('top:68%', false)
        ->assertSee('text-align:right', false)
        ->assertSee($backgroundPath, false)
        ->assertSee('Karibu kwenye harusi yetu')
        ->assertSee('Mavazi ya kijani.');

    expect($template->fresh()->accent)->toBe('#b8860b');
});

test('text positions are dragged on the preview while creating an event, without a number panel', function () {
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $slots = CardTextSlots::defaults();
    $slots['headline'] = ['top' => 70.0, 'left' => 12.0, 'width' => 76.0, 'align' => 'left'];

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertDontSee('data-create-slot-top', false)
        ->assertDontSee('data-create-slot-key', false)
        ->assertSee('data-create-slots', false)
        ->assertSee('jp-card--placed', false);

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Harusi ya Neema',
            'type' => 'wedding',
            'venue' => 'Arusha',
            'event_date' => now()->addMonth()->format('Y-m-d H:i'),
            'invitation_template_id' => $template->id,
            'headline' => 'Karibu sana',
            'text_slots' => $slots,
        ])
        ->assertRedirect();

    $event = Event::query()->where('user_id', $host->id)->latest('id')->first();
    $guest = Guest::factory()->for($event)->create();

    expect($event)->not->toBeNull()
        ->and($event->card_design['text_slots']['headline']['align'] ?? null)->toBe('left')
        ->and($event->cardDesign()['text_slots']['headline']['top'] ?? null)->toBe(70.0);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card--placed', false)
        ->assertSee('top:70%', false)
        ->assertSee('text-align:left', false)
        ->assertSee('Karibu sana');
});

test('the template stays in charge when the host keeps its values', function () {
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['card_design' => ['accent' => '#000000']]);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'accent' => '#B8860B',
            'text_slots' => CardTextSlots::defaults(),
        ]))
        ->assertSessionHasNoErrors();

    $event->refresh();

    expect($event->card_design)->not->toHaveKey('accent')
        ->and($event->card_design['text_slots'] ?? null)->not->toBeNull()
        ->and($event->invitation_template_id)->toBe($template->id);

    $template->update(['accent' => '#123456']);

    expect($event->fresh()->cardDesign()['accent'])->toBe('#123456');
});

test('text positions are kept on the event invitation', function () {
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => $template->id,
        'card_design' => null,
    ]);
    $slots = CardTextSlots::defaults();
    $slots['message'] = ['top' => 80.0, 'left' => 12.0, 'width' => 42.0, 'height' => 12.0, 'align' => 'center'];

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'text_slots' => $slots,
        ]))
        ->assertSessionHasNoErrors();

    $event->refresh();
    $guest = Guest::factory()->for($event)->create();

    expect((float) ($event->card_design['text_slots']['message']['top'] ?? 0))->toBe(80.0)
        ->and((float) ($event->card_design['text_slots']['message']['width'] ?? 0))->toBe(42.0)
        ->and((float) ($event->card_design['text_slots']['message']['height'] ?? 0))->toBe(12.0)
        ->and((float) ($event->cardDesign()['text_slots']['message']['top'] ?? 0))->toBe(80.0)
        ->and((float) ($event->cardDesign()['text_slots']['message']['width'] ?? 0))->toBe(42.0)
        ->and((float) ($event->cardDesign()['text_slots']['message']['height'] ?? 0))->toBe(12.0);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('top:80%', false)
        ->assertSee('width:42%', false)
        ->assertSee('height:12%', false);
});

test('a host removes their own picture and the file is deleted', function () {
    Storage::fake('public');
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $path = UploadedFile::fake()->image('old.jpg')->store('card-backgrounds/events', 'public');
    $event = Event::factory()->for($host)->create(['invitation_template_id' => $template->id, 'card_design' => ['background_path' => $path]]);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, ['remove_background' => '1']))
        ->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($path);
    expect($event->fresh()->card_design)->toBeNull();
});

test('a host photo replaces the sample and stays in the same frame', function () {
    Storage::fake('public');
    $template = InvitationTemplate::factory()->create([
        'name' => 'Couple Arch',
        'portrait' => [
            'path' => 'card-templates/portraits/couple-formal.jpg',
            'shape' => 'arch',
        ],
    ]);
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['invitation_template_id' => $template->id]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card__photo--arch', false)
        ->assertSee('card-templates/portraits/couple-formal.jpg', false);

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'portrait' => UploadedFile::fake()->image('ours.jpg'),
        ]))
        ->assertSessionHasNoErrors();

    $path = $event->fresh()->card_design['portrait_path'];

    expect($path)->toStartWith('card-portraits/events/');
    Storage::disk('public')->assertExists($path);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('jp-card__photo--arch', false)
        ->assertSee($path, false)
        ->assertDontSee('couple-formal.jpg', false);
});

test('the design form rejects invalid colours and fonts', function () {
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, ['paper' => 'red', 'font' => 'comic-sans']))
        ->assertSessionHasErrors(['paper', 'font']);
});

test('a host cannot design another host\'s card', function () {
    $template = harusiGoldTemplate();
    $event = Event::factory()->for(User::factory())->create();

    $this->actingAs(User::factory()->create())
        ->get(route('events.design.edit', $event))
        ->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, ['accent' => '#000000']))
        ->assertNotFound();

    expect($event->fresh()->card_design)->toBeNull();
});

test('a super admin creates a template with font, layout, picture and default wording', function () {
    Storage::fake('public');
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('admin.templates.store'), [
            'name' => 'Kanga Modern',
            'category' => 'wedding',
            'price' => 0,
            'paper' => '#FAF7F7',
            'ink' => '#16171A',
            'accent' => '#940000',
            'font' => CardFont::Montserrat->value,
            'layout' => CardLayout::Minimal->value,
            'default_headline' => 'Tunawaalika',
            'default_message' => 'Karibuni sana.',
            'background' => UploadedFile::fake()->image('kanga.png', 600, 900),
            'motif' => 'Kanga border',
            'description' => 'Clean modern card.',
        ])
        ->assertSessionHasNoErrors();

    $template = InvitationTemplate::query()->where('name', 'Kanga Modern')->sole();

    expect($template->font)->toBe(CardFont::Montserrat)
        ->and($template->layout)->toBe(CardLayout::Minimal)
        ->and($template->default_headline)->toBe('Tunawaalika');

    Storage::disk('public')->assertExists($template->background_path);

    $this->actingAs($admin)
        ->get(route('admin.templates.index'))
        ->assertOk()
        ->assertSee('jp-card--minimal', false)
        ->assertSee($template->background_path, false);

    $this->actingAs($admin)->delete(route('admin.templates.destroy', $template));

    Storage::disk('public')->assertMissing($template->background_path);
});

test('the design page picks the card from the same searchable list as a new event', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'invitation_template_id' => InvitationTemplate::factory()->create(['name' => 'Card 08'])->id,
    ]);

    foreach (range(1, 7) as $number) {
        InvitationTemplate::factory()->create(['name' => 'Card 0'.$number]);
    }

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee('data-template-select-search', false)
        ->assertSee('value="Card 08"', false)
        ->assertSee('data-template-hover-preview', false)
        ->assertSee('data-template-name="card 06', false)
        ->assertSee('data-template-name="card 01', false)
        ->assertDontSee('design-template-more', false)
        ->assertDontSee(__('View more'));
});

test('the public templates page shows six cards and hides the rest', function () {
    foreach (range(1, 8) as $number) {
        InvitationTemplate::factory()->create(['name' => 'Card 0'.$number]);
    }

    $page = $this->get(route('templates.index'))
        ->assertOk()
        ->assertSee(__('Design in Canva'))
        ->assertSee('emca-canva-action', false)
        ->assertSee(route('login', ['next' => 'templates']), false)
        ->assertSee(__('Open Canva'))
        ->assertSee('emca-template-fold', false)
        ->assertSee(__('View more'))
        ->assertSee('emca-envelope', false)
        ->assertSee('emca-template-envelope', false)
        ->assertSee('jp-card--sample', false)
        ->assertSee('emca-envelope__invite', false);

    expect(substr_count($page->getContent(), 'data-fold-item hidden'))->toBe(2);
});

test('the public gallery mixes categories instead of stacking one season', function () {
    foreach (['christmas', 'birthday', 'easter', 'gala_dinner'] as $category) {
        InvitationTemplate::factory()->create([
            'name' => 'Gallery '.$category.' A',
            'category' => $category,
            'background_path' => 'cards/scene-'.$category.'-a.jpg',
        ]);
        InvitationTemplate::factory()->create([
            'name' => 'Gallery '.$category.' B',
            'category' => $category,
            'background_path' => 'cards/scene-'.$category.'-b.jpg',
        ]);
    }

    $categories = InvitationTemplate::query()
        ->catalog()
        ->orderedForGallery()
        ->limit(4)
        ->pluck('category')
        ->map(fn ($category) => is_object($category) ? ($category->value ?? $category->slug ?? (string) $category) : (string) $category)
        ->unique()
        ->values();

    expect($categories)->toHaveCount(4)
        ->and($categories->all())->toEqual(['christmas', 'birthday', 'easter', 'gala_dinner']);
});

test('open canva on the public templates page continues to the template library after sign-in', function () {
    User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->get(route('login', ['next' => 'templates']))->assertOk();

    $this->post(route('login'), [
        'phone' => '0712345678',
        'password' => 'Secret@12',
    ])->assertRedirect(route('template-library.index'));
});

test('a new account from open canva reaches the template library and is reminded to finish the profile', function () {
    User::factory()->create([
        'phone' => '+255787000111',
        'password' => 'Secret@12',
        'profile_completed_at' => null,
    ]);

    $this->get(route('login', ['next' => 'templates']))->assertOk();

    $this->post(route('login'), [
        'phone' => '0787000111',
        'password' => 'Secret@12',
    ])->assertRedirect(route('template-library.index'));

    $this->get(route('template-library.index'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Update profile'), false);
});

test('a visitor who picks a public card starts the next event with that card', function () {
    $template = InvitationTemplate::factory()->create(['name' => 'Chosen Card']);
    User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->get(route('templates.index'))
        ->assertOk()
        ->assertSee(route('register', ['template' => $template->id]), false);

    $this->get(route('register', ['template' => $template->id]))
        ->assertOk()
        ->assertSee(route('login', ['template' => $template->id]), false);

    $this->post(route('login'), [
        'phone' => '0712345678',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));

    $this->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('value="Chosen Card"', false);

    $this->get(route('events.index'))
        ->assertOk()
        ->assertDontSee('value="Chosen Card"', false);
});

test('a new host keeps the chosen public card through registration', function () {
    $template = InvitationTemplate::factory()->create(['name' => 'Chosen Card']);

    $this->get(route('register', ['template' => $template->id]));

    $this->post(route('register'), [
        'first_name' => 'Amina',
        'last_name' => 'Mwangi',
        'phone' => '+255692586046',
        'email' => 'amina@example.com',
        'password' => 'Secret@12',
        'password_confirmation' => 'Secret@12',
        'terms' => '1',
    ])->assertRedirect(route('register.subscription'));

    expect(session('chosen_invitation_template_id'))->toBe($template->id);
});

test('an unknown public card does not change where sign-in goes', function () {
    User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->get(route('register', ['template' => 999999]));

    $this->post(route('login'), [
        'phone' => '0712345678',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));
});

test('a host can attach a short intro video that guests see after the envelope', function () {
    Storage::fake('public');
    $template = harusiGoldTemplate();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['invitation_template_id' => $template->id]);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->put(route('events.design.update', $event), invitationDesignForm($event, $template, [
            'intro_video' => UploadedFile::fake()->create('open.mp4', 1200, 'video/mp4'),
        ]))
        ->assertRedirect(route('events.design.edit', $event));

    $path = $event->fresh()->card_design['intro_video_path'] ?? null;

    expect($path)->toBeString()->toStartWith('card-intros/events/')
        ->and($event->fresh()->introVideoUrl())->toStartWith('/storage/card-intros/events/');

    Storage::disk('public')->assertExists($path);

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-invite-video', false)
        ->assertSee(__('Continue to invitation'))
        ->assertSee($event->fresh()->introVideoUrl(), false);
});

test('the wallet top-up form shows the real payment logos', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('wallet.index'))
        ->assertOk()
        ->assertSee('images/payments/mpesa.png', false)
        ->assertSee('images/payments/airtel-money.png', false)
        ->assertSee('images/payments/mixx-by-yas.png', false)
        ->assertSee('images/payments/halopesa.png', false);
});
