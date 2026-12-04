<?php

use App\Models\User;
use App\Support\CloudflareTurnstile;
use Illuminate\Support\Facades\Http;

test('the sign-in page hides Cloudflare verification until keys are configured', function () {
    config([
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('cf-turnstile', false)
        ->assertDontSee('challenges.cloudflare.com/turnstile', false)
        ->assertDontSee(__('Enter the number you use to sign in. It starts with 0, for example 0692586046.'), false)
        ->assertDontSee(__('Use more than 8 characters, with an uppercase letter, a number, and a symbol.'), false);
});

test('the sign-in page shows Cloudflare Turnstile when keys are configured', function () {
    config([
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('cf-turnstile', false)
        ->assertSee('data-sitekey="1x00000000000000000000AA"', false)
        ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
});

test('sign-in is blocked when Cloudflare verification fails', function () {
    config([
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
    ]);

    Http::fake([
        CloudflareTurnstile::SiteverifyUrl => Http::response(['success' => false], 200),
    ]);

    $user = User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'phone' => '0712345678',
            'password' => 'Secret@12',
            'cf-turnstile-response' => 'bad-token',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => __('Please complete the Cloudflare verification.'),
        ]);

    $this->assertGuest();
    expect($user->fresh())->not->toBeNull();
});

test('sign-in continues after Cloudflare verification succeeds', function () {
    config([
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
    ]);

    Http::fake([
        CloudflareTurnstile::SiteverifyUrl => Http::response(['success' => true], 200),
    ]);

    $user = User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->post(route('login'), [
        'phone' => '0712345678',
        'password' => 'Secret@12',
        'cf-turnstile-response' => 'good-token',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);

    Http::assertSent(function ($request): bool {
        return $request->url() === CloudflareTurnstile::SiteverifyUrl
            && $request['response'] === 'good-token';
    });
});
