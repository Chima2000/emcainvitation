<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestGalaPhoto;
use App\Models\User;
use App\Support\EventModules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('a guest can upload a photo when guest gala is on', function () {
    Storage::fake('public');

    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['guest_gala' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('data-jp-gala', false)
        ->assertSee(__('Add photo'));

    $this->post(route('invitations.gala.store', $guest->token), [
        'photo' => UploadedFile::fake()->image('party.jpg', 800, 600),
        'caption' => 'Table cheers',
    ])->assertRedirect(route('invitations.show', $guest->token));

    $photo = $event->galaPhotos()->sole();

    expect($photo->guest_id)->toBe($guest->id)
        ->and($photo->caption)->toBe('Table cheers');

    Storage::disk('public')->assertExists($photo->path);
});

test('guest gala upload is hidden and blocked when the module is off', function () {
    Storage::fake('public');

    $event = Event::factory()->create([
        'enabled_modules' => EventModules::normalize(['guest_gala' => false]),
    ]);
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertDontSee('data-jp-gala', false);

    $this->post(route('invitations.gala.store', $guest->token), [
        'photo' => UploadedFile::fake()->image('party.jpg'),
    ])->assertNotFound();
});

test('host can open and delete guest gala photos and other hosts cannot', function () {
    Storage::fake('public');

    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guest_gala' => true]),
    ]);
    $guest = Guest::factory()->for($event)->create(['name' => 'Asha']);
    $path = 'guest-gala/'.$event->id.'/demo.jpg';
    Storage::disk('public')->put($path, 'fake-image');
    $photo = GuestGalaPhoto::factory()->forGuest($guest)->create([
        'path' => $path,
        'caption' => 'Hello',
    ]);

    $this->actingAs($host)
        ->get(route('events.guest-gala.index', $event))
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'guest-gala']));

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'modal' => 'guest-gala']))
        ->assertOk()
        ->assertSee('id="guest-gala-modal"', false)
        ->assertSee('Asha')
        ->assertSee('Hello');

    $this->actingAs($other)
        ->get(route('events.guest-gala.index', $event))
        ->assertNotFound();

    $this->actingAs($host)
        ->delete(route('events.guest-gala.destroy', [$event, $photo]))
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'guest-gala']));

    expect(GuestGalaPhoto::query()->whereKey($photo->id)->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($path);
});

test('guest gala routes return not found when the module is off for the host', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize(['guest_gala' => false]),
    ]);

    $this->actingAs($host)
        ->get(route('events.guest-gala.index', $event))
        ->assertNotFound();
});
