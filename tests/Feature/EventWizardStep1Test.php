<?php

use App\EventStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Support\CategoryCardWording;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('create modal exposes timezone, a start-again button, no autosave and the cover field', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('name="timezone"', false)
        ->assertSee('data-create-event-reset', false)
        ->assertSee('emca-create-event-icon-btn--close', false)
        ->assertDontSee('data-event-draft-saved', false)
        ->assertDontSee('data-event-draft-key', false)
        ->assertSee('name="cover"', false)
        ->assertSee('accept="image/jpeg,image/png,image/webp"', false);
});

test('create modal asks who is inviting and guides each type with its own example wording', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('name="hosts_line"', false)
        ->assertDontSee('data-event-message-templates=', false)
        ->assertDontSee('name="bride_family"', false)
        ->assertSee(__('Who is inviting'))
        ->assertSee(CategoryCardWording::for(EventCategory::options()->first()?->slug)['hosts_line']);
});

test('the typed who-is-inviting words are stored and printed on the card, nothing is generated', function () {
    $host = User::factory()->create(['name' => 'Account Owner']);

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Send Off ya Rehema',
            'intent' => 'draft',
            'host_name' => $host->name,
            'type' => 'sendoff',
            'hosts_line' => 'Familia ya Msaky na Familia ya Thadeo',
        ])
        ->assertSessionHasNoErrors('createEvent')
        ->assertRedirect();

    $event = $host->events()->sole();

    expect($event->hosts_line)->toBe('Familia ya Msaky na Familia ya Thadeo')
        ->and($event->cardHostsLabel())->toBe('Familia ya Msaky na Familia ya Thadeo')
        ->and($event->kicker)->toBeNull()
        ->and($event->invite_line)->toBeNull()
        ->and($event->message)->toBeNull();

    $event->update(['hosts_line' => null]);

    expect($event->fresh()->cardHostsLabel())->toBe('Account Owner');
});

test('events index shows continue editing on draft tiles', function () {
    $host = User::factory()->create();
    Event::factory()->for($host)->draft()->create(['title' => 'Draft Birthday']);

    $this->actingAs($host)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('Draft Birthday')
        ->assertSee(__('Continue editing'));
});

test('title-only draft create fills placeholders and default timezone', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Early draft',
            'intent' => 'draft',
            'host_name' => $host->name,
        ])
        ->assertSessionHasNoErrors('createEvent')
        ->assertRedirect();

    $event = $host->events()->sole();

    expect($event->title)->toBe('Early draft')
        ->and($event->status)->toBe(EventStatus::Draft)
        ->and($event->venue)->toBe(__('To be confirmed'))
        ->and($event->type->slug)->toBe('other')
        ->and($event->timezone)->toBe('Africa/Dar_es_Salaam')
        ->and($event->event_date)->not->toBeNull();
});

test('submit intent still requires venue and event date', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->from(route('events.index', ['new' => 1]))
        ->post(route('events.store'), [
            'title' => 'Incomplete submit',
            'intent' => 'submit',
            'host_name' => $host->name,
            'type' => 'wedding',
        ])
        ->assertRedirect(route('events.index', ['new' => 1]))
        ->assertSessionHasErrors(['venue', 'event_date'], errorBag: 'createEvent');

    expect($host->events()->count())->toBe(0);
});

test('maps url must be google maps not an iframe embed', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->from(route('events.index', ['new' => 1]))
        ->post(route('events.store'), [
            'title' => 'Maps check',
            'intent' => 'draft',
            'host_name' => $host->name,
            'type' => 'wedding',
            'venue' => 'Arusha',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'maps_url' => '<iframe src="https://maps.google.com"></iframe>',
        ])
        ->assertRedirect(route('events.index', ['new' => 1]))
        ->assertSessionHasErrors('maps_url', errorBag: 'createEvent');

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Maps check',
            'intent' => 'draft',
            'host_name' => $host->name,
            'type' => 'wedding',
            'venue' => 'Arusha',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'maps_url' => 'https://maps.app.goo.gl/abc123',
            'timezone' => 'Africa/Nairobi',
        ])
        ->assertSessionHasNoErrors('createEvent')
        ->assertRedirect();

    expect($host->events()->sole()->timezone)->toBe('Africa/Nairobi')
        ->and($host->events()->sole()->maps_url)->toBe('https://maps.app.goo.gl/abc123');
});

test('cover upload stores a public path within size and mime rules', function () {
    Storage::fake('public');
    $host = User::factory()->create();
    $cover = UploadedFile::fake()->image('cover.jpg', 800, 600);

    $this->actingAs($host)
        ->post(route('events.store'), [
            'title' => 'Covered event',
            'intent' => 'draft',
            'host_name' => $host->name,
            'type' => 'wedding',
            'venue' => 'Dar',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'cover' => $cover,
        ])
        ->assertSessionHasNoErrors('createEvent')
        ->assertRedirect();

    $event = $host->events()->sole();

    expect($event->cover_path)->not->toBeNull();
    Storage::disk('public')->assertExists($event->cover_path);
});

test('another host cannot update an event', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $event = Event::factory()->for($owner)->draft()->create();

    $this->actingAs($intruder)
        ->put(route('events.update', $event), [
            'title' => 'Hijacked',
            'type' => 'wedding',
            'host_name' => $intruder->name,
            'venue' => 'Somewhere',
            'event_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'intent' => 'draft',
        ])
        ->assertNotFound();

    expect($event->refresh()->title)->not->toBe('Hijacked');
});
