<?php

use App\Models\InvitationTemplate;
use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config([
        'services.canva.client_id' => 'canva-client',
        'services.canva.client_secret' => 'canva-secret',
        'services.canva.redirect_uri' => 'http://127.0.0.1:3001/auth/canva/callback',
        'services.canva.return_navigation' => false,
    ]);
});

test('bringing back canva artwork opens the admin review page', function () {
    Storage::fake('public');
    Http::fake([
        'https://api.canva.com/rest/v1/*' => Http::sequence()
            ->push(['job' => ['id' => 'export-admin', 'status' => 'success', 'urls' => ['https://export.test/admin.png']]])
            ->push(['job' => ['id' => 'export-admin', 'status' => 'success', 'urls' => ['https://export.test/admin.png']]]),
        'https://export.test/admin.png' => Http::response('png-bytes', 200),
    ]);

    $admin = User::factory()->create([
        'role' => UserRole::SuperAdmin,
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
    ]);

    Cache::put('canva.pending_admin_design.'.$admin->id, 'DAFADMIN1', now()->addHour());

    $this->actingAs($admin)
        ->post(route('admin.canva.import'))
        ->assertRedirect(route('admin.templates.canva.create'));

    $this->actingAs($admin)
        ->get(route('admin.templates.canva.create'))
        ->assertOk()
        ->assertSee(__('Artwork from Canva'))
        ->assertSee(__('Save into the catalog'))
        ->assertSee(__('Save template'));
});

test('an admin saves reviewed canva artwork as a catalog template', function () {
    Storage::fake('public');
    $admin = User::factory()->superAdmin()->create();
    $path = 'card-backgrounds/templates/pending-canva.png';
    Storage::disk('public')->put($path, 'png-bytes');

    Cache::put('canva.pending_template.'.$admin->id, [
        'background_path' => $path,
        'design_id' => 'DAFADMIN2',
    ], now()->addHour());

    $this->actingAs($admin)
        ->post(route('admin.templates.canva.store'), [
            'name' => 'Wedding Canva',
            'category' => 'wedding',
            'price' => 0,
            'paper' => '#faf7f7',
            'ink' => '#16171a',
            'accent' => '#940000',
            'font' => 'playfair',
            'layout' => 'classic',
            'motif' => 'Canva',
            'description' => 'Designed in Canva and saved in the catalog.',
        ])
        ->assertRedirect(route('admin.templates.index'))
        ->assertSessionHasNoErrors();

    $template = InvitationTemplate::query()->where('name', 'Wedding Canva')->sole();

    expect($template->background_path)->toBe($path)
        ->and($template->canva_design_id)->toBe('DAFADMIN2')
        ->and(Cache::has('canva.pending_template.'.$admin->id))->toBeFalse();
});

test('the templates page points admins to review pending canva artwork', function () {
    Storage::fake('public');
    $admin = User::factory()->superAdmin()->create();
    $path = 'card-backgrounds/templates/ready.png';
    Storage::disk('public')->put($path, 'png-bytes');
    Cache::put('canva.pending_template.'.$admin->id, [
        'background_path' => $path,
        'design_id' => 'DAFREADY1',
    ], now()->addHour());

    $this->actingAs($admin)
        ->get(route('admin.templates.index'))
        ->assertOk()
        ->assertSee(__('1. Open Canva'))
        ->assertSee(__('2. Bring back from Canva'))
        ->assertSee(__('Your Canva artwork is ready to review.'))
        ->assertSee(route('admin.templates.canva.create'), false)
        ->assertDontSee(__('Use the Canva artwork I just brought back'));
});
