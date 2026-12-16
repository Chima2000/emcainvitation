<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\Setting;
use App\Models\User;
use App\UserRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

test('a guest is sent to sign in before the admin dashboard', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));
});

test('a host cannot open the admin dashboard', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('a super admin is redirected away from the host dashboard', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('a super admin sees host onboarding instead of the event dashboard', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-bs-theme="light"', false)
        ->assertSee('data-admin-theme="emca"', false)
        ->assertSee(__('Onboard a host'), false)
        ->assertSee(__('Recent hosts'), false)
        ->assertSee(__('Recent events'), false)
        ->assertSee(__('Hosts'), false)
        ->assertSee(route('demos.index'), false)
        ->assertDontSee('id="logoutConfirmationModal"', false)
        ->assertSee(route('logout'), false)
        ->assertSee('data-emca-confirm-title="'.e(__('Confirm sign out')).'"', false)
        ->assertSee('data-emca-confirm="'.e(__('Are you sure you want to sign out of your account?')).'"', false)
        ->assertSee('data-emca-confirm-cancel="'.e(__('Stay signed in')).'"', false)
        ->assertDontSee(__('New event'), false)
        ->assertDontSee(route('events.create'), false);
});

test('a super admin onboards hosts from a modal and the standalone create page is gone', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee(__('User accounts'), false)
        ->assertSee(__('Users'), false)
        ->assertSee('id="onboardHostModal"', false)
        ->assertSee('data-bs-target="#onboardHostModal"', false)
        ->assertSee(__('Create the account. The host chooses a password and adds their location after signing in.'), false)
        ->assertSee(__('The system creates a temporary password and sends it to the host by SMS with the sign-in link.'), false)
        ->assertSee(__('A host who is already registered cannot be onboarded again.'), false)
        ->assertSee(__('Create host'), false)
        ->assertDontSee(__('2. Optional location'), false)
        ->assertDontSee('name="country"', false)
        ->assertDontSee('id="onboard-host-password"', false);

    $this->actingAs($admin)
        ->get('/admin/users/create')
        ->assertStatus(404);
});

test('a super admin sees hosts and events on the overview', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create(['name' => 'Neema Ally']);

    Event::factory()->for($host)->create([
        'title' => 'Harusi ya Neema',
        'type' => 'wedding',
        'host_name' => 'Neema',
        'venue' => 'Arusha',
        'event_date' => now()->addWeek(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Neema Ally')
        ->assertSee('Harusi ya Neema')
        ->assertSee('Arusha')
        ->assertSee(__('Event types'), false)
        ->assertSee(__('Upcoming events'), false);
});

test('the admin dashboard charts platform activity from real records', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['type' => 'wedding']);
    Guest::factory()->for($event)->attending()->count(2)->create();
    Guest::factory()->for($event)->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('emca-dashboard.js', false)
        ->assertViewHas('stats', fn (array $stats): bool => $stats['hosts'] === 1
            && $stats['events'] === 1
            && $stats['guests'] === 3
            && $stats['attending_percent'] === 67)
        ->assertViewHas('chart', fn (array $chart): bool => $chart['activity']['series'][0]['data']->last() === 1
            && $chart['activity']['series'][1]['data']->last() === 1
            && $chart['replies']['data']->all() === [2, 1, 0]
            && $chart['types']['data']->all() === [1]);
});

test('a super admin onboards a host who then signs in with the local number', function () {
    fakeSmsGateway();
    rememberOnboardPasswordTemplate();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Neema',
        'last_name' => 'Ally',
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
        'password' => 'Secret@12',
        'password_confirmation' => 'Secret@12',
        'country' => 'Tanzania',
        'region' => 'Arusha',
        'district' => 'Meru District',
        'ward' => 'Akheri',
        'street' => 'Nkoaranga Road',
        'role' => UserRole::SuperAdmin->value,
    ])->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', __('Host account saved. A temporary password was sent by SMS.'));

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('data-emca-swal-icon="success"', false)
        ->assertSee('data-emca-swal-title="'.e(__('Successful')).'"', false)
        ->assertSee(__('Host account saved. A temporary password was sent by SMS.'), false)
        ->assertDontSee('data-emca-open="1"', false);

    $host = User::query()->where('phone', '+255754111222')->first();
    $password = temporaryPasswordFromOnboardSms();

    expect($host)->not->toBeNull()
        ->and($host->role)->toBe(UserRole::Host)
        ->and($host->name)->toBe('Neema Ally')
        ->and($host->country)->toBeNull()
        ->and($host->region)->toBeNull()
        ->and($host->hasCompletedProfile())->toBeFalse()
        ->and($host->mustChangePassword())->toBeTrue()
        ->and(Hash::check($password, $host->password))->toBeTrue()
        ->and(Hash::check('Secret@12', $host->password))->toBeFalse()
        ->and(lastSentSms()['to'])->toBe('255754111222')
        ->and(lastSentSms()['text'])->toContain($password)
        ->and(lastSentSms()['text'])->toContain(route('login'));

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0754111222',
        'password' => $password,
    ])->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', __('Successfully logged in.'));

    $this->assertAuthenticatedAs($host);

    $this->get(route('dashboard'))
        ->assertRedirect(route('profile.edit'));

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('id="choosePasswordModal"', false)
        ->assertSee('data-emca-open="1"', false)
        ->assertSee(__('Choose your password'), false)
        ->assertSee('data-bs-backdrop="static"', false);
});

test('an onboarded host chooses a password before adding a location', function () {
    fakeSmsGateway();
    rememberOnboardPasswordTemplate();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Neema',
        'last_name' => 'Ally',
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
    ])->assertRedirect(route('admin.users.index'));

    $host = User::query()->where('phone', '+255754111222')->firstOrFail();
    $password = temporaryPasswordFromOnboardSms();

    expect($host->profile_completed_at)->toBeNull()
        ->and($host->mustChangePassword())->toBeTrue();

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0754111222',
        'password' => $password,
    ])->assertRedirect(route('profile.edit'));

    $this->from(route('profile.edit'))
        ->put(route('profile.update'), [
            'country' => 'Tanzania',
            'region' => 'Arusha',
            'district' => 'Meru District',
            'ward' => 'Akheri',
            'street' => 'Nkoaranga Road',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($host->fresh()->hasCompletedProfile())->toBeFalse()
        ->and($host->fresh()->mustChangePassword())->toBeTrue();

    $this->from(route('profile.edit'))
        ->followingRedirects()
        ->put(route('profile.password'), [
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertOk()
        ->assertSee('id="choosePasswordModal"', false)
        ->assertSee('data-emca-swal-icon="error"', false)
        ->assertSee('data-emca-swal-title="'.e(__('Denied')).'"', false);

    expect($host->fresh()->mustChangePassword())->toBeTrue()
        ->and(Hash::check($password, $host->fresh()->password))->toBeTrue();

    $this->put(route('profile.password'), [
        'password' => 'Host@1234',
        'password_confirmation' => 'Host@1234',
    ])->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', __('Your password is saved.'));

    expect($host->fresh()->mustChangePassword())->toBeFalse()
        ->and(Hash::check('Host@1234', $host->fresh()->password))->toBeTrue();

    $this->get(route('dashboard'))
        ->assertRedirect(route('subscription.index'))
        ->assertSessionHas('status', __('Your password is saved.'));

    $this->get(route('subscription.index'))
        ->assertOk()
        ->assertSee('data-emca-swal-icon="success"', false)
        ->assertSee(__('Your password is saved.'), false)
        ->assertDontSee(__('Finish your profile. You can update your location whenever you are ready.'), false)
        ->assertDontSee(__('Update profile'), false)
        ->assertDontSee('id="choosePasswordModal"', false);

    $this->put(route('profile.password'), [
        'password' => 'Another@123',
        'password_confirmation' => 'Another@123',
    ])->assertForbidden();

    $this->put(route('profile.update'), [
        'country' => 'Tanzania',
        'region' => 'Arusha',
        'district' => 'Meru District',
        'ward' => 'Akheri',
        'street' => 'Nkoaranga Road',
    ])->assertRedirect(route('dashboard'));

    expect($host->fresh()->hasCompletedProfile())->toBeTrue();
});

test('onboarding rejects a phone number that starts with 0', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '0754111222',
            'email' => 'neema@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors([
            'phone' => __('Enter the phone number starting with +255, for example +255692586046.'),
        ]);

    expect(User::query()->where('email', 'neema@example.com')->exists())->toBeFalse();
});

test('onboarding texts the saved host message with the temporary password and sign-in link', function () {
    fakeSmsGateway();
    Setting::store(['messages.host_onboard' => 'Karibu {name} kwenye {app}. Nenosiri {password}. Ingia {link}']);
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Asha',
        'last_name' => 'Juma',
        'phone' => '+255754222333',
        'email' => 'asha@example.com',
    ])->assertRedirect(route('admin.users.index'));

    $host = User::query()->where('phone', '+255754222333')->firstOrFail();
    $text = lastSentSms()['text'];
    preg_match('/Nenosiri (.+)\\. Ingia /', $text, $matches);
    $password = $matches[1] ?? '';

    expect($text)->toStartWith('Karibu Asha Juma kwenye '.config('app.product_name').'. Nenosiri ')
        ->and($text)->toEndWith('Ingia '.route('login'))
        ->and($password)->not->toBe('')
        ->and(Hash::check($password, $host->password))->toBeTrue()
        ->and(mb_strlen($password))->toBeGreaterThanOrEqual(9)
        ->and($password)->toMatch('/\\p{Lu}/u')
        ->and($password)->toMatch('/[0-9]/')
        ->and($password)->toMatch('/[^A-Za-z0-9]/');
});

test('onboarding sends the temporary password text without waiting for a queue worker', function () {
    fakeSmsGateway();
    Queue::fake();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255754222333',
            'email' => 'asha@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', __('Host account saved. A temporary password was sent by SMS.'));

    expect(lastSentSms()['to'])->toBe('255754222333');
    Queue::assertNothingPushed();
});

test('onboarding still creates the host when the gateway rejects the text', function () {
    fakeSmsGateway(422);
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Neema',
        'last_name' => 'Ally',
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
    ])->assertRedirect(route('admin.users.index'));

    $host = User::query()->where('phone', '+255754111222')->firstOrFail();
    $status = (string) session('status');
    $password = temporaryPasswordFromStatus($status, $host->password);

    expect($host->role)->toBe(UserRole::Host)
        ->and($password)->not->toBe('')
        ->and($status)->toBe(__('Host account saved. The text could not be sent, so share this temporary password with the host: :password', [
            'password' => $password,
        ]));
});

test('onboarding shows the temporary password when the gateway answers but refuses the number', function () {
    config([
        'services.sms.base_url' => 'https://sms.test/send',
        'services.sms.username' => 'emca',
        'services.sms.password' => 'secret',
        'services.sms.from' => 'JUMUIKA',
    ]);
    Http::fake([
        'sms.test/*' => Http::response([
            'messages' => [[
                'to' => '255754111222',
                'status' => ['groupName' => 'REJECTED', 'name' => 'REJECTED_SOURCE'],
            ]],
        ], 200),
    ]);
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Neema',
        'last_name' => 'Ally',
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
    ])->assertRedirect(route('admin.users.index'));

    $host = User::query()->where('phone', '+255754111222')->firstOrFail();
    $status = (string) session('status');
    $password = temporaryPasswordFromStatus($status, $host->password);

    expect($password)->not->toBe('')
        ->and($status)->toBe(__('Host account saved. The text could not be sent, so share this temporary password with the host: :password', [
            'password' => $password,
        ]));
});

test('onboarding still creates the host when SMS is not set up', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Neema',
        'last_name' => 'Ally',
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
    ])->assertRedirect(route('admin.users.index'));

    $host = User::query()->where('phone', '+255754111222')->firstOrFail();
    $status = (string) session('status');
    $password = temporaryPasswordFromStatus($status, $host->password);

    expect($host->role)->toBe(UserRole::Host)
        ->and($password)->not->toBe('')
        ->and($status)->toBe(__('Host account saved. SMS is not set up, so share this temporary password with the host: :password', [
            'password' => $password,
        ]));

    Http::assertNothingSent();

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0754111222',
        'password' => $password,
    ])->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($host);
});

test('an already registered host cannot be onboarded again', function () {
    fakeSmsGateway();
    rememberOnboardPasswordTemplate();
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create([
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
        'password' => 'Secret@12',
    ]);
    $passwordHash = $host->password;

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '+255754111222',
            'email' => 'other@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors([
            'phone' => __('This host is already registered and cannot be onboarded again.'),
        ]);

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->followingRedirects()
        ->post(route('admin.users.store'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '+255754111222',
            'email' => 'other@example.com',
        ])
        ->assertOk()
        ->assertSee('id="onboardHostModal"', false)
        ->assertSee('data-emca-open="1"', false)
        ->assertSee('class="modal-footer"', false)
        ->assertSee(__('Create host'), false)
        ->assertDontSee('data-step-next', false)
        ->assertSee('role="alert"', false)
        ->assertSee('data-emca-swal-icon="error"', false)
        ->assertSee('data-emca-swal-title="'.e(__('Denied')).'"', false)
        ->assertSee(__('This host is already registered and cannot be onboarded again.'), false);

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '+255754999888',
            'email' => 'NEEMA@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors([
            'email' => __('This host is already registered and cannot be onboarded again.'),
        ]);

    User::factory()->create([
        'phone' => '+255754555666',
        'email' => 'Asha@Example.com',
        'password' => 'Secret@12',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'first_name' => 'Asha',
            'last_name' => 'Juma',
            'phone' => '+255754777888',
            'email' => 'asha@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors([
            'email' => __('This host is already registered and cannot be onboarded again.'),
        ]);

    expect(User::query()->where('phone', '+255754111222')->count())->toBe(1)
        ->and(User::query()->where('email', 'other@example.com')->exists())->toBeFalse()
        ->and(User::query()->where('phone', '+255754777888')->exists())->toBeFalse()
        ->and($host->fresh()->password)->toBe($passwordHash)
        ->and(Hash::check('Secret@12', $host->fresh()->password))->toBeTrue();

    Http::assertNothingSent();
});

test('an already registered host stored with a local phone cannot be onboarded again', function () {
    fakeSmsGateway();
    $admin = User::factory()->superAdmin()->create();
    User::factory()->create([
        'phone' => '0754111222',
        'email' => 'local@example.com',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '+255754111222',
            'email' => 'new-host@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors([
            'phone' => __('This host is already registered and cannot be onboarded again.'),
        ]);

    expect(User::query()->where('email', 'new-host@example.com')->exists())->toBeFalse();

    Http::assertNothingSent();
});

test('onboarding the same host a second time does not send another temporary password', function () {
    fakeSmsGateway();
    rememberOnboardPasswordTemplate();
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'Neema',
        'last_name' => 'Ally',
        'phone' => '+255754111222',
        'email' => 'neema@example.com',
    ])->assertRedirect(route('admin.users.index'));

    $host = User::query()->where('phone', '+255754111222')->firstOrFail();
    $passwordHash = $host->password;

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'first_name' => 'Neema',
            'last_name' => 'Ally',
            'phone' => '+255754111222',
            'email' => 'neema@example.com',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors([
            'phone' => __('This host is already registered and cannot be onboarded again.'),
            'email' => __('This host is already registered and cannot be onboarded again.'),
        ]);

    expect(User::query()->where('email', 'neema@example.com')->count())->toBe(1)
        ->and($host->fresh()->password)->toBe($passwordHash);

    Http::assertSentCount(1);
});

test('a host cannot onboard another host', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('admin.users.store'), [
            'first_name' => 'Stolen',
            'last_name' => 'Account',
            'phone' => '+255754333444',
            'email' => 'stolen@example.com',
        ])
        ->assertForbidden();

    expect(User::query()->where('email', 'stolen@example.com')->exists())->toBeFalse();
});

test('a guest cannot onboard a host', function () {
    $this->post(route('admin.users.store'), [
        'first_name' => 'Stolen',
        'last_name' => 'Account',
        'phone' => '+255754333444',
        'email' => 'stolen@example.com',
    ])->assertRedirect(route('login'));

    expect(User::query()->where('email', 'stolen@example.com')->exists())->toBeFalse();
});

test('the host list escapes the account name', function () {
    $admin = User::factory()->superAdmin()->create();
    User::factory()->create([
        'name' => "Neema <script>alert('x')</script>",
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Neema &lt;script&gt;', false)
        ->assertDontSee("<script>alert('x')</script>", false);
});

test('a super admin changes a host phone and keeps the current password and role', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create([
        'phone' => '+255712345678',
        'password' => 'Secret@12',
    ]);

    $this->actingAs($admin)->put(route('admin.users.update', $host), [
        'first_name' => 'Neema',
        'last_name' => 'Updated',
        'phone' => '+255713333444',
        'email' => 'neema.updated@example.com',
        'password' => '',
        'password_confirmation' => '',
        'role' => UserRole::SuperAdmin->value,
    ])->assertRedirect(route('admin.users.show', $host));

    $host->refresh();

    expect($host->name)->toBe('Neema Updated')
        ->and($host->phone)->toBe('+255713333444')
        ->and($host->email)->toBe('neema.updated@example.com')
        ->and($host->role)->toBe(UserRole::Host);

    $this->post(route('logout'));

    $this->post(route('login'), [
        'phone' => '0713333444',
        'password' => 'Secret@12',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($host);
});

test('a super admin cannot remove their own account', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();

    $this->assertModelExists($admin);
});

test('editing a host opens the edit modal on the show page', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.users.edit', $host))
        ->assertRedirect(route('admin.users.show', ['user' => $host, 'edit' => 1]));

    $this->actingAs($admin)
        ->get(route('admin.users.show', ['user' => $host, 'edit' => 1]))
        ->assertOk()
        ->assertSee('id="editHostModal"', false)
        ->assertSee('data-emca-open="1"', false)
        ->assertSeeInOrder([
            'name="password"',
            'data-password-toggle',
            'name="password_confirmation"',
            'data-password-toggle',
        ], false)
        ->assertSee('fi-rr-eye', false)
        ->assertSee(__('Show password'), false)
        ->assertSee(__('Edit host'), false)
        ->assertSee(__('Save host'), false)
        ->assertDontSee(__('Location and address'), false)
        ->assertDontSee(__('Country'), false)
        ->assertDontSee(__('Region'), false)
        ->assertDontSee('name="country"', false)
        ->assertDontSee('name="address_line"', false);
});

test('editing a super admin says account and does not ask for a location', function () {
    $admin = User::factory()->superAdmin()->create([
        'profile_completed_at' => null,
        'country' => null,
        'region' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.show', ['user' => $admin, 'edit' => 1]))
        ->assertOk()
        ->assertSee(__('Edit account'), false)
        ->assertSee(__('Save account'), false)
        ->assertDontSee(__('Edit host'), false)
        ->assertDontSee(__('Location and address'), false)
        ->assertDontSee('name="country"', false)
        ->assertDontSee('name="address_line"', false);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'first_name' => 'Asha',
            'last_name' => $admin->last_name,
            'phone' => $admin->phone,
            'email' => $admin->email,
        ])
        ->assertRedirect(route('admin.users.show', $admin))
        ->assertSessionHas('status', __('Account updated.'));

    $admin->refresh();

    expect($admin->first_name)->toBe('Asha')
        ->and($admin->country)->toBeNull()
        ->and($admin->address_line)->toBeNull();
});

test('invalid host edits reopen the modal on the show page', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create([
        'email' => 'host@example.com',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.users.show', $host))
        ->followingRedirects()
        ->put(route('admin.users.update', $host), [
            'first_name' => 'Neema',
            'last_name' => 'Host',
            'phone' => 'not-a-phone',
            'email' => 'not-an-email',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertOk()
        ->assertSee('id="editHostModal"', false)
        ->assertSee('data-emca-open="1"', false);

    $this->actingAs($admin)
        ->from(route('admin.users.show', $host))
        ->put(route('admin.users.update', $host), [
            'first_name' => 'Neema',
            'last_name' => 'Host',
            'phone' => 'not-a-phone',
            'email' => 'not-an-email',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('admin.users.show', ['user' => $host, 'edit' => 1]))
        ->assertSessionHasErrors(['phone', 'email'], errorBag: 'hostEdit');
});

test('a host cannot edit another host account', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($host)
        ->get(route('admin.users.edit', $other))
        ->assertForbidden();

    $this->actingAs($host)
        ->put(route('admin.users.update', $other), [
            'first_name' => 'Stolen',
            'last_name' => 'Name',
            'phone' => '+255713333444',
            'email' => 'stolen@example.com',
        ])
        ->assertForbidden();
});

test('the lead list is the host list with only leads', function () {
    $admin = User::factory()->superAdmin()->create();
    User::factory()->create(['name' => 'Host Person']);
    $lead = User::factory()->create(['name' => 'Lead Person', 'role' => UserRole::Lead]);

    $this->actingAs($admin)
        ->get(route('admin.leads.index'))
        ->assertOk()
        ->assertSee(__('Lead accounts'), false)
        ->assertSee('Lead Person', false)
        ->assertDontSee('Host Person', false)
        ->assertSee(route('demos.index'), false)
        ->assertSee(__('Leads'), false);

    $this->actingAs($admin)
        ->get(route('admin.users.show', ['user' => $lead, 'edit' => 1]))
        ->assertOk()
        ->assertSee('id="editHostModal"', false)
        ->assertSee('data-emca-open="1"', false)
        ->assertSee(__('Edit lead'), false)
        ->assertSee(__('Save lead'), false)
        ->assertSee('data-password-toggle', false);

    $this->actingAs(User::factory()->create())
        ->get(route('admin.leads.index'))
        ->assertForbidden();
});

test('a super admin removes a host account', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $host))
        ->assertRedirect(route('admin.users.index'));

    $this->assertModelMissing($host);
});

function rememberOnboardPasswordTemplate(): void
{
    Setting::store(['messages.host_onboard' => 'password={password} link={link}']);
}

function temporaryPasswordFromOnboardSms(): string
{
    preg_match('/^password=(.+) link=/', lastSentSms()['text'], $matches);

    return $matches[1] ?? '';
}

function temporaryPasswordFromStatus(string $status, string $hashedPassword): string
{
    foreach (preg_split('/\s+/', $status) ?: [] as $token) {
        if (Hash::check($token, $hashedPassword)) {
            return $token;
        }
    }

    return '';
}
