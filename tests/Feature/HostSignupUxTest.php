<?php

use App\Models\Setting;
use App\Models\User;
use App\PaymentMethod;
use App\SubscriptionPeriod;
use App\Support\ChosenSubscriptionPlan;
use App\Support\WorldLocations;
use App\TopUpStatus;

/**
 * @return array<string, string>
 */
function signupHostDetails(): array
{
    return [
        'first_name' => 'Amina',
        'last_name' => 'Juma',
        'phone' => '+255712345678',
        'email' => 'amina@example.com',
        'password' => 'Secret@12',
        'password_confirmation' => 'Secret@12',
        'terms' => '1',
    ];
}

test('pricing shows hosting plans that start registration with a chosen period', function () {
    $this->get(route('pricing'))
        ->assertOk()
        ->assertSee(__('Start with this plan'), false)
        ->assertSee(route('register', ['plan' => SubscriptionPeriod::Month->value]), false);
});

test('a host account is created only after subscription payment details are submitted', function () {
    fakeSmsGateway();
    Setting::store(['registration.verify_phone' => '0']);

    $this->get(route('register', ['plan' => SubscriptionPeriod::Month->value]))
        ->assertOk()
        ->assertSee(__('You chose the :plan hosting plan. Verify your phone, then pay to create the account. You can add your location after you sign in.', [
            'plan' => SubscriptionPeriod::Month->label(),
        ]), false);

    $this->post(route('register'), signupHostDetails())
        ->assertRedirect(route('register.subscription'));

    expect(User::query()->count())->toBe(0);
    $this->assertGuest();

    expect(User::query()->count())->toBe(0)
        ->and(session(ChosenSubscriptionPlan::SessionKey))->toBe(SubscriptionPeriod::Month->value);

    $this->post(route('register.subscription.payment'), [
        'period' => SubscriptionPeriod::Month->value,
        'method' => PaymentMethod::Mpesa->value,
        'reference' => 'QK71SIGNUP1',
        'payer_phone' => '0712345678',
    ])->assertRedirect(route('subscription.index'));

    $user = User::query()->sole();

    expect($user->phone)->toBe('+255712345678')
        ->and($user->country)->toBeNull()
        ->and($user->hasCompletedProfile())->toBeFalse()
        ->and($user->hasActiveSubscription())->toBeFalse()
        ->and($user->topUpRequests()->where('status', TopUpStatus::Pending)->count())->toBe(1);

    $this->assertAuthenticatedAs($user);
});

test('the registration OTP form auto-submits when the code is complete', function () {
    fakeSmsGateway();

    $this->post(route('register'), signupHostDetails());

    $this->get(route('register.verify'))
        ->assertOk()
        ->assertSee('data-otp-auto-submit', false)
        ->assertSee('data-otp-input', false);
});

test('a host can save a listed location outside Tanzania', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);
    $region = WorldLocations::regions('Kenya')[0];
    $district = WorldLocations::districts('Kenya', $region)[0];

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'country' => 'Kenya',
            'region' => $region,
            'district' => $district,
            'ward' => '__manual__',
            'ward_manual' => 'Town Centre',
            'street' => 'Moi Avenue',
        ])
        ->assertRedirect(route('dashboard'));

    $host->refresh();

    expect($host->country)->toBe('Kenya')
        ->and($host->region)->toBe($region)
        ->and($host->district)->toBe($district)
        ->and($host->ward)->toBe('Town Centre')
        ->and($host->hasCompletedProfile())->toBeTrue();
});

test('location lookup endpoints return searchable country and region lists', function () {
    $this->getJson(route('locations.countries', ['q' => 'Ken']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Kenya']);

    $this->getJson(route('locations.countries', ['q' => 'United Republic of Tanzania']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Tanzania']);

    $this->getJson(route('locations.countries', ['q' => 'DR Congo']))
        ->assertOk()
        ->assertJsonFragment(['name' => 'Democratic Republic of the Congo']);

    $this->getJson(route('locations.regions', ['country' => 'Kenya', 'q' => 'Nai']))
        ->assertOk()
        ->assertJsonFragment(['Nairobi']);

    $this->getJson(route('locations.wards', [
        'country' => 'Kenya',
        'region' => 'Nairobi',
        'district' => 'Dagoretti',
        'q' => 'Kawangware',
    ]))
        ->assertOk()
        ->assertJsonFragment(['Kawangware']);

    $this->getJson(route('locations.districts', [
        'country' => 'Uganda',
        'region' => 'Central',
        'q' => 'Kampala',
    ]))
        ->assertOk()
        ->assertJsonFragment(['Kampala']);

    $this->getJson(route('locations.streets', [
        'country' => 'Tanzania',
        'region' => 'Arusha',
        'q' => '1st',
    ]))
        ->assertOk()
        ->assertJsonFragment(['1st Street']);
});
