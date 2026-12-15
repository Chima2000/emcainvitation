<?php

use App\Models\User;
use App\UserRole;

test('a guest is sent to sign in before opening profile details', function () {
    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));
});

test('an incomplete host can open the dashboard and is reminded to finish the profile', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee($host->name, false)
        ->assertSee($host->email, false)
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Choose your location'), false)
        ->assertDontSee(__('Country'), false)
        ->assertDontSee(__('House, building or landmark (optional)'), false)
        ->assertDontSee('name="country"', false)
        ->assertSee('profile-edit-page-content', false)
        ->assertSee('profile-edit-page', false)
        ->assertSee('justify-content-center', false);

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Update profile'), false);
});

test('a lead opens the dashboard before adding a location', function () {
    $lead = User::factory()->create([
        'role' => UserRole::Lead,
        'profile_completed_at' => null,
        'password' => 'Secret@12',
        'phone' => '+255712000333',
    ]);

    $this->actingAs($lead)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false);

    $this->actingAs($lead)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false);

    $this->actingAs($lead)
        ->get(route('become-host.create'))
        ->assertOk()
        ->assertSee(__('Register as a host'), false);

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0712000333',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));
});

test('a host saves a listed location before accessing the dashboard', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Meru District',
            'ward' => 'Akheri',
            'street' => 'Nkoaranga Road',
            'address_line' => 'Near the market',
            'role' => 'super_admin',
        ])
        ->assertRedirect(route('dashboard'));

    $host->refresh();

    expect($host->country)->toBe('Tanzania')
        ->and($host->region)->toBe('Arusha')
        ->and($host->district)->toBe('Meru District')
        ->and($host->ward)->toBe('Akheri')
        ->and($host->street)->toBe('Nkoaranga Road')
        ->and($host->address_line)->toBe('Near the market')
        ->and($host->role->value)->toBe('host')
        ->and($host->hasCompletedProfile())->toBeTrue();

    $this->actingAs($host)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false);
});

test('a host cannot submit a district that belongs to a different region', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Ilala Municipal',
            'ward' => 'Buguruni',
            'street' => 'Nkoaranga Road',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['district', 'ward']);

    expect($host->fresh()->profile_completed_at)->toBeNull();
});

test('a host can enter a location manually when it is missing from the list', function () {
    $host = User::factory()->create(['profile_completed_at' => null]);

    $this->actingAs($host)
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => '__manual__',
            'region_manual' => 'New Region',
            'district' => '__manual__',
            'district_manual' => 'New District',
            'ward' => '__manual__',
            'ward_manual' => 'New Ward',
            'street' => 'New Street',
        ])
        ->assertRedirect(route('dashboard'));

    expect($host->fresh()->only(['region', 'district', 'ward', 'street']))->toBe([
        'region' => 'New Region',
        'district' => 'New District',
        'ward' => 'New Ward',
        'street' => 'New Street',
    ]);
});

test('a super admin cannot change a host profile through the self-service form', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Meru District',
            'ward' => 'Akheri',
            'street' => 'Nkoaranga Road',
        ])
        ->assertForbidden();
});
