<?php

use App\Models\Event;
use App\Models\User;
use App\Support\CanvaClient;
use App\Support\CanvaJwt;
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
        'app.url' => 'https://emcainvitation.test',
        'services.canva.scopes' => 'design:content:write design:content:read design:meta:read asset:write',
        'services.canva.design_width' => 1080,
        'services.canva.design_height' => 1520,
    ]);

    Storage::fake('public');
});

test('a host without canva is sent to connect before the editor', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'Garden party']);

    $this->actingAs($host)
        ->get(route('canva.event', $event))
        ->assertRedirect(route('canva.connect', ['return_to' => route('canva.event', $event, absolute: false)]));
});

test('a host connects canva and opens the event editor', function () {
    Http::fake([
        'https://api.canva.com/auth/v1/oauth/token' => Http::response([
            'access_token' => 'access-1',
            'refresh_token' => 'refresh-1',
            'expires_in' => 14400,
            'token_type' => 'Bearer',
        ]),
        'https://api.canva.com/rest/v1/designs' => Http::response([
            'design' => [
                'id' => 'DAF123',
                'title' => 'Garden party',
                'urls' => [
                    'edit_url' => 'https://www.canva.com/api/design/token/edit',
                    'view_url' => 'https://www.canva.com/api/design/token/view',
                ],
            ],
        ]),
    ]);

    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['title' => 'Garden party']);

    $connect = $this->actingAs($host)
        ->get(route('canva.connect', ['return_to' => '/events/'.$event->id.'/canva']))
        ->assertRedirect();

    $authorizeUrl = (string) $connect->headers->get('Location');
    parse_str((string) parse_url($authorizeUrl, PHP_URL_QUERY), $query);
    $state = (string) ($query['state'] ?? '');

    expect($state)->not->toBeEmpty()
        ->and(Cache::has('canva.oauth.'.$state))->toBeTrue();

    $this->get(route('canva.callback', [
        'code' => 'auth-code',
        'state' => $state,
    ]))->assertRedirect('https://emcainvitation.test/events/'.$event->id.'/canva');

    $host->refresh();
    expect($host->hasCanvaConnection())->toBeTrue();

    $response = $this->actingAs($host)
        ->get(route('canva.event', $event));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith('https://www.canva.com/api/design/token/edit');
});

test('opening canva without a design id uploads the event artwork into a new design', function () {
    Storage::disk('public')->put('card-backgrounds/events/seed.png', 'png-bytes');

    Http::fake([
        'https://api.canva.com/rest/v1/asset-uploads' => Http::response([
            'job' => [
                'id' => 'upload-1',
                'status' => 'success',
                'asset' => ['id' => 'ASSET1', 'type' => 'image', 'name' => 'seed.png'],
            ],
        ]),
        'https://api.canva.com/rest/v1/designs' => Http::response([
            'design' => [
                'id' => 'DAFSEED',
                'title' => 'Seeded party',
                'urls' => [
                    'edit_url' => 'https://www.canva.com/api/design/seeded/edit',
                    'view_url' => 'https://www.canva.com/api/design/seeded/view',
                ],
            ],
        ]),
    ]);

    $host = User::factory()->create([
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
    ]);
    $event = Event::factory()->for($host)->create([
        'title' => 'Seeded party',
        'card_design' => ['background_path' => 'card-backgrounds/events/seed.png'],
    ]);

    $this->actingAs($host)
        ->get(route('canva.event', $event))
        ->assertRedirect();

    Http::assertSent(fn ($request) => $request->url() === 'https://api.canva.com/rest/v1/asset-uploads');
    Http::assertSent(function ($request) {
        if ($request->url() !== 'https://api.canva.com/rest/v1/designs') {
            return false;
        }

        $body = $request->data();

        return ($body['asset_id'] ?? null) === 'ASSET1';
    });

    expect($event->fresh()->card_design['canva_design_id'] ?? null)->toBe('DAFSEED');
});

test('opening canva with an existing design id skips the asset upload', function () {
    Http::fake([
        'https://api.canva.com/rest/v1/designs/DAFOLD' => Http::response([
            'design' => [
                'id' => 'DAFOLD',
                'urls' => [
                    'edit_url' => 'https://www.canva.com/api/design/old/edit',
                    'view_url' => 'https://www.canva.com/api/design/old/view',
                ],
            ],
        ]),
    ]);

    $host = User::factory()->create([
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
    ]);
    $event = Event::factory()->for($host)->create([
        'card_design' => [
            'canva_design_id' => 'DAFOLD',
            'background_path' => 'card-backgrounds/events/ignored.png',
        ],
    ]);

    Storage::disk('public')->put('card-backgrounds/events/ignored.png', 'png-bytes');

    $this->actingAs($host)
        ->get(route('canva.event', $event))
        ->assertRedirect();

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'asset-uploads'));
    Http::assertSent(fn ($request) => $request->url() === 'https://api.canva.com/rest/v1/designs/DAFOLD');
});

test('returning from canva saves the artwork on the event', function () {
    Http::fake([
        'https://api.canva.com/rest/v1/exports' => Http::response([
            'job' => ['id' => 'export-1', 'status' => 'success', 'urls' => ['https://export.test/card.png']],
        ]),
        'https://api.canva.com/rest/v1/exports/export-1' => Http::response([
            'job' => ['id' => 'export-1', 'status' => 'success', 'urls' => ['https://export.test/card.png']],
        ]),
        'https://export.test/card.png' => Http::response('png-bytes', 200, ['Content-Type' => 'image/png']),
    ]);

    $this->mock(CanvaJwt::class, function ($mock) {
        $mock->shouldReceive('verifyReturnToken')
            ->once()
            ->with('return-jwt')
            ->andReturn([
                'design_id' => 'DAF123',
                'correlation_state' => 'corrstate12345678901234',
                'sub' => 'canva-user',
                'team_id' => 'canva-team',
            ]);
    });

    $host = User::factory()->create([
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
    ]);
    $event = Event::factory()->for($host)->create();

    Cache::put('canva.return.corrstate12345678901234', [
        'context' => 'event',
        'user_id' => $host->id,
        'event_id' => $event->id,
        'design_id' => 'DAF123',
    ], now()->addHour());

    $next = route('events.design.edit', $event, absolute: false);

    $this->get(route('canva.callback', ['correlation_jwt' => 'return-jwt']))
        ->assertRedirect('https://emcainvitation.test'.route('canva.returned', ['next' => $next], absolute: false))
        ->assertSessionHas('status');

    $event->refresh();

    expect($event->card_design['canva_design_id'] ?? null)->toBe('DAF123')
        ->and($event->card_design['background_path'] ?? null)->not->toBeNull();

    Storage::disk('public')->assertExists($event->card_design['background_path']);

    $this->actingAs($host)
        ->get(route('canva.returned', ['next' => $next]))
        ->assertOk()
        ->assertSee(__('Continue in Emca'))
        ->assertSee($next, false);
});

test('the event design page offers an active open canva link', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->get(route('events.design.edit', $event))
        ->assertOk()
        ->assertSee(route('canva.event', $event), false)
        ->assertSee('data-emca-canva-open', false)
        ->assertDontSee('target="_blank" rel="noopener">'.__('Edit card in Canva'), false)
        ->assertSee(__('Edit card in Canva'))
        ->assertSee(route('template-library.index', ['event' => $event]), false)
        ->assertSee(__('Browse all cards'))
        ->assertSee(route('template-library.index', ['event' => $event, 'mine' => 1]))
        ->assertSee(__('Pick from my templates'))
        ->assertDontSee(__('Plain card'))
        ->assertDontSee(__('No template'))
        ->assertDontSee('disabled>'.__('Open Canva'), false);
});

test('the host library canva card opens the canva route', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('template-library.index'))
        ->assertOk()
        ->assertSee(route('canva.library'), false)
        ->assertSee('data-emca-canva-open', false)
        ->assertDontSee('disabled>'.__('Open Canva'), false);
});

test('a guest on the public templates page still starts at sign-in', function () {
    $this->get(route('templates.index'))
        ->assertOk()
        ->assertSee(route('login', ['next' => 'templates']), false);
});

test('canva stays closed when credentials are missing', function () {
    config([
        'services.canva.client_id' => null,
        'services.canva.client_secret' => null,
        'services.canva.redirect_uri' => null,
    ]);

    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($host)
        ->from(route('events.design.edit', $event))
        ->get(route('canva.event', $event))
        ->assertRedirect('https://emcainvitation.test/')
        ->assertSessionHasErrors('canva');
});

test('a super admin can start canva for a template', function () {
    Http::fake([
        'https://api.canva.com/rest/v1/designs' => Http::response([
            'design' => [
                'id' => 'DAF999',
                'urls' => [
                    'edit_url' => 'https://www.canva.com/api/design/admin-token/edit',
                    'view_url' => 'https://www.canva.com/api/design/admin-token/view',
                ],
            ],
        ]),
    ]);

    $admin = User::factory()->create([
        'role' => UserRole::SuperAdmin,
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.canva'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toStartWith('https://www.canva.com/api/design/admin-token/edit');
});

test('bring back from canva imports the design onto the event', function () {
    Http::fake([
        'https://api.canva.com/rest/v1/exports' => Http::response([
            'job' => ['id' => 'export-2', 'status' => 'success', 'urls' => ['https://export.test/back.png']],
        ]),
        'https://export.test/back.png' => Http::response('png-bytes', 200),
    ]);

    $host = User::factory()->create([
        'canva_access_token' => 'access-1',
        'canva_refresh_token' => 'refresh-1',
        'canva_token_expires_at' => now()->addHour(),
    ]);
    $event = Event::factory()->for($host)->create([
        'card_design' => ['canva_design_id' => 'DAF456'],
    ]);

    $this->actingAs($host)
        ->post(route('canva.event.import', $event))
        ->assertRedirect(route('events.design.edit', $event));

    $event->refresh();

    expect($event->card_design['background_path'] ?? null)->not->toBeNull();
    Storage::disk('public')->assertExists($event->card_design['background_path']);
});

test('the canva client builds a pkce authorization url', function () {
    $client = app(CanvaClient::class);
    $pkce = $client->pkcePair();
    $url = $client->authorizationUrl($pkce['challenge'], 'state-1');

    expect(strlen($pkce['verifier']))->toBeGreaterThanOrEqual(43)
        ->and($url)->toContain('https://www.canva.com/api/oauth/authorize')
        ->and($url)->toContain('client_id=canva-client')
        ->and($url)->toContain('code_challenge_method=S256')
        ->and($url)->toContain(rawurlencode('design:content:write design:content:read design:meta:read asset:write'));
});
