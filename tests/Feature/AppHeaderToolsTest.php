<?php

use App\Models\Event;
use App\Models\User;
use App\Support\AppQuickNav;
use App\Support\EventModules;

test('host dashboard header includes quick search and live clock', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-emca-quick-search', false)
        ->assertSee('data-emca-clock', false)
        ->assertSee('emca-header-end', false)
        ->assertSee('emca-header-search-wrap--compact', false)
        ->assertSee('d-none d-md-flex', false)
        ->assertSee(__('Search modules or actions…'))
        ->assertSee('emca-header.js', false)
        ->assertSee('data-emca-sign-out', false)
        ->assertSee('data-emca-confirm="'.e(__('Are you sure you want to sign out of your account?')).'"', false)
        ->assertSee('emca-swal-runtime.js', false)
        ->assertSee('sweetalert2.all.min.js', false)
        ->assertDontSee('<a class="nav-link" href="'.e(route('dashboard')).'">'.e(__('Overview')).'</a>', false)
        ->assertDontSee('<a class="nav-link" href="'.e(route('events.index')).'">'.e(__('Events')).'</a>', false)
        ->assertDontSee('<a class="nav-link" href="'.e(route('template-library.index')).'">'.e(__('Templates')).'</a>', false);
});

test('flash toasts use Successful and Denied titles', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->withSession(['status' => 'Host removed.'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-emca-swal-icon="success"', false)
        ->assertSee('data-emca-swal-title="'.e(__('Successful')).'"', false)
        ->assertSee('Host removed.', false)
        ->assertDontSee('data-emca-swal-title="'.e(__('Saved')).'"', false);

    $this->actingAs($host)
        ->withSession(['error' => 'That action was rejected.'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-emca-swal-icon="error"', false)
        ->assertSee('data-emca-swal-title="'.e(__('Denied')).'"', false)
        ->assertSee('That action was rejected.', false);
});

test('admin header keeps search and adds live clock', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-emca-quick-search', false)
        ->assertSee('data-emca-clock', false)
        ->assertSee(route('admin.search'), false)
        ->assertSee('data-emca-sign-out', false)
        ->assertSee('emca-swal-runtime.js', false)
        ->assertSee('sweetalert2.all.min.js', false)
        ->assertSee(__('Overview'))
        ->assertSee(__('Users'))
        ->assertSee('data-emca-quick-search-data', false);
});

test('admin quick nav catalog includes module suggestions', function () {
    $admin = User::factory()->superAdmin()->create();
    $labels = collect(AppQuickNav::for($admin))->pluck('label')->all();

    expect($labels)->toContain(__('Users'))
        ->and($labels)->toContain(__('Top-ups'))
        ->and($labels)->toContain(__('Search records'));
});

test('quick nav keywords match common host search terms', function () {
    $host = User::factory()->create();
    $haystack = collect(AppQuickNav::for($host))
        ->map(fn (array $item) => $item['keywords'])
        ->implode(' ');

    expect($haystack)->toContain('wageni')
        ->and($haystack)->toContain('pochi')
        ->and($haystack)->toContain('matukio')
        ->and($haystack)->toContain('wallet')
        ->and($haystack)->toContain('contacts');
});

test('quick nav includes the open event workspace modules', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => EventModules::normalize([
            'check_in' => true,
            'messages' => true,
            'committees' => true,
        ]),
    ]);

    $items = AppQuickNav::for($host, $event);
    $labels = collect($items)->pluck('label')->all();

    expect($labels)->toContain(__('Guests'))
        ->and($labels)->toContain(__('Analytics'))
        ->and($labels)->toContain(__('Door'))
        ->and($labels)->toContain(__('Committees'))
        ->and($labels)->toContain(__('New event'));
});
