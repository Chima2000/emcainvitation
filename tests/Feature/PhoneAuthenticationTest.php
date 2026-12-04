<?php

use App\Models\Event;
use App\Models\User;
use App\PaymentMethod;
use App\SubscriptionPeriod;
use App\UserRole;
use Database\Seeders\SuperAdminSeeder;

test('the sign-in form asks for a phone number that starts with 0', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('name="phone"', false)
        ->assertSee('jumuika-phone-flag', false)
        ->assertSee('0692586046', false)
        ->assertDontSee(__('Enter the number you use to sign in. It starts with 0, for example 0692586046.'), false)
        ->assertDontSee(__('Use more than 8 characters, with an uppercase letter, a number, and a symbol.'), false)
        ->assertSee('data-password-toggle', false)
        ->assertSee(__('Show password'), false)
        ->assertDontSee('name="email"', false);

    expect(substr_count($response->getContent(), 'class="jumuika-phone-flag"'))->toBe(2)
        ->and(substr_count($response->getContent(), 'class="jumuika-password-toggle"'))->toBe(1);
});

test('the registration form starts the phone number with +255', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('name="first_name"', false)
        ->assertSee('name="last_name"', false)
        ->assertSee('value="+255"', false)
        ->assertSee('jumuika-phone-flag', false)
        ->assertSee('fill="#09f"', false)
        ->assertSee('data-password-toggle', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee(__('Show password'), false)
        ->assertSee('+255692586046', false)
        ->assertSee(__('Enter 10 digits starting with 0 or 12 digits starting with 255, for example 0692586046 or 255692586046.'), false)
        ->assertSee('name="email"', false);

    expect(substr_count($response->getContent(), 'class="jumuika-password-toggle"'))->toBe(2);
});

test('registration stores a host and ignores a submitted role', function () {
    $this->post(route('register'), [
        'first_name' => 'Amina',
        'last_name' => 'Juma',
        'phone' => '+255 712 345 678',
        'email' => 'amina@example.com',
        'password' => 'Secret@12',
        'password_confirmation' => 'Secret@12',
        'terms' => '1',
        'role' => UserRole::SuperAdmin->value,
    ])->assertRedirect(route('register.profile'));

    expect(session('pending_registration.phone'))->toBe('+255712345678')
        ->and(session('pending_registration.email'))->toBe('amina@example.com')
        ->and(User::query()->count())->toBe(0);

    $this->put(route('register.profile.update'), [
        'country' => 'Tanzania',
        'region' => 'Arusha',
        'district' => 'Meru District',
        'ward' => 'Akheri',
        'street' => 'Nkoaranga Road',
    ]);

    $this->post(route('register.subscription.payment'), [
        'period' => SubscriptionPeriod::Week->value,
        'method' => PaymentMethod::Mpesa->value,
        'reference' => 'QK71PHONEAUTH',
    ])->assertRedirect(route('subscription.index'));

    $user = User::query()->where('phone', '+255712345678')->first();

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Host)
        ->and($user->name)->toBe('Amina Juma')
        ->and($user->email)->toBe('amina@example.com');

    $this->assertAuthenticatedAs($user);
});

test('registration rejects a phone number with an invalid length', function () {
    $this->from(route('register'))
        ->post(route('register'), [
            'first_name' => 'Amina',
            'last_name' => 'Juma',
            'phone' => '071234567',
            'email' => 'amina@example.com',
            'password' => 'Secret@12',
            'password_confirmation' => 'Secret@12',
            'terms' => '1',
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'phone' => __('Enter a Tanzanian phone number as 10 digits starting with 0 or 12 digits starting with 255, for example 0692586046 or 255692586046.'),
        ]);

    $this->assertGuest();
});

test('a host signs in with the local number and the password used at registration', function () {
    $this->post(route('register'), [
        'first_name' => 'Amina',
        'last_name' => 'Juma',
        'phone' => '+255712345678',
        'email' => 'amina@example.com',
        'password' => 'Secret@12',
        'password_confirmation' => 'Secret@12',
        'terms' => '1',
    ]);

    $this->put(route('register.profile.update'), [
        'country' => 'Tanzania',
        'region' => 'Arusha',
        'district' => 'Meru District',
        'ward' => 'Akheri',
        'street' => 'Nkoaranga Road',
    ]);

    $this->post(route('register.subscription.payment'), [
        'period' => SubscriptionPeriod::Week->value,
        'method' => PaymentMethod::Mpesa->value,
        'reference' => 'QK71SIGNINREG',
    ]);

    $user = User::query()->where('phone', '+255712345678')->firstOrFail();

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0712345678',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);

    $this->get(route('dashboard'))
        ->assertRedirect(route('subscription.index'));
});

test('sign-in rejects the international number', function () {
    User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'phone' => '+255712345678',
            'password' => 'Secret@12',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'phone' => __('Enter the phone number starting with 0, for example 0692586046.'),
        ]);

    $this->assertGuest();
});

test('sign-in rejects a password that misses a required part', function (string $password, string $message) {
    User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'phone' => '0712345678',
            'password' => $password,
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'password' => $message,
        ]);

    $this->assertGuest();
})->with([
    'eight characters' => ['Short@12', 'Sehemu ya nenosiri iwe na herufi angalau 9.'],
    'no uppercase letter' => ['longsecret1!', 'Nenosiri liwe na angalau herufi kubwa moja.'],
    'no number' => ['Longsecret!!', 'Sehemu ya nenosiri iwe na angalau nambari moja.'],
    'no symbol' => ['Longsecret12', 'Sehemu ya nenosiri iwe na angalau alama moja.'],
]);

test('sign-in rejects a wrong password', function () {
    User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'phone' => '0712345678',
            'password' => 'Wrong@123',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'phone' => __('These credentials do not match our records.'),
        ]);

    $this->assertGuest();
});

test('a host signs in on the overview even after opening another page', function () {
    $host = User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);
    $event = Event::factory()->for($host)->create();

    $this->get(route('events.show', $event))->assertRedirect(route('login'));

    $this->post(route('login'), [
        'phone' => '0712345678',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('Overview'), false);
});

test('the seeded super admin signs in with 0692586046 and opens the admin dashboard', function () {
    $this->seed(SuperAdminSeeder::class);

    $this->post(route('login'), [
        'phone' => '0692586046',
        'password' => 'Chima@97!',
    ])->assertRedirect(route('admin.dashboard'));

    $admin = User::query()->where('phone', '+255692586046')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->isSuperAdmin())->toBeTrue()
        ->and($admin->name)->toBe('Super Admin');

    $this->assertAuthenticatedAs($admin);
});
