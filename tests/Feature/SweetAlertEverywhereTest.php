<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;

test('no page or script uses the browser confirm or alert boxes', function () {
    $files = collect([
        ...glob(resource_path('views/**/*.blade.php')),
        ...glob(resource_path('views/*/*/*.blade.php')),
        ...glob(resource_path('views/*/*/*/*.blade.php')),
        ...glob(resource_path('views/*/*.blade.php')),
        ...glob(resource_path('js/*.js')),
        ...glob(public_path('admin/assets/js/emca-*.js')),
    ])->unique();

    $offenders = $files
        ->filter(fn (string $path) => preg_match('/(?<![\w.])(window\.)?(confirm|alert)\(/', file_get_contents($path)) === 1)
        ->map(fn (string $path) => str_replace(base_path().DIRECTORY_SEPARATOR, '', $path))
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

test('host pages load the themed alerts and ask before deleting', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'My wedding']);
    $guest = Guest::factory()->for($event)->create();

    $this->actingAs($host)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('window.emcaSwalText', false)
        ->assertSee('data-emca-confirm-title="'.e(__('Delete this event?')).'"', false)
        ->assertSee('data-emca-confirm-ok="'.e(__('Yes, delete')).'"', false)
        ->assertDontSee('onsubmit="return confirm', false)
        ->assertDontSee('logoutConfirmationModal', false);

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee('data-emca-confirm="'.e(__('Remove :name?', ['name' => $guest->name])).'"', false);
});

test('public pages also load the themed alerts', function () {
    $event = Event::factory()->create();
    $guest = Guest::factory()->for($event)->create();

    $this->get(route('invitations.show', $guest->token))
        ->assertOk()
        ->assertSee('window.emcaSwalText', false);
});
