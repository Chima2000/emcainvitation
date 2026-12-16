<?php

use App\Jobs\SendVerificationSms;
use App\Models\DemoRequest;
use App\Models\TopUpRequest;
use App\Models\User;
use App\PaymentMethod;
use App\SubscriptionPeriod;
use Illuminate\Support\Facades\Queue;

test('the super admin header shows the pending top-up count on the bell', function () {
    $admin = User::factory()->superAdmin()->create();
    $host = User::factory()->create();

    TopUpRequest::factory()->for($host)->create(['reference' => 'NOTE1AAA']);
    TopUpRequest::factory()->for($host)->create(['reference' => 'NOTE2BBB']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('fi-rr-bell', false)
        ->assertSee('emca-header-badge', false)
        ->assertSee('data-emca-topup-count', false)
        ->assertSee('>2</span>', false)
        ->assertSee(__('Top-ups to confirm'), false)
        ->assertSee(__('Review top-ups'), false);
});

test('admins are texted when a host submits a subscription payment for confirmation', function () {
    fakeSmsGateway();
    Queue::fake();

    $admin = User::factory()->superAdmin()->create(['phone' => '+255700000001']);
    $host = User::factory()->withoutSubscription()->create(['name' => 'Amina Juma']);

    $this->actingAs($host)
        ->post(route('subscription.payment'), [
            'period' => SubscriptionPeriod::Month->value,
            'method' => PaymentMethod::Mpesa->value,
            'reference' => 'QK71ADMINSMS',
        ])
        ->assertRedirect(route('subscription.index'));

    Queue::assertPushed(SendVerificationSms::class, function (SendVerificationSms $job) use ($admin): bool {
        $expected = trans_choice(
            ':app: :count top-up is waiting for confirmation.|:app: :count top-ups are waiting for confirmation.',
            1,
            ['app' => config('app.product_name'), 'count' => 1],
        );

        return $job->phone === $admin->phone
            && str_contains($job->text, $expected)
            && str_contains($job->text, 'Amina Juma')
            && str_contains($job->text, '15,000');
    });
});

test('admins are texted when a host submits a wallet top-up', function () {
    fakeSmsGateway();
    Queue::fake();

    $admin = User::factory()->superAdmin()->create(['phone' => '+255700000002']);
    $host = User::factory()->create(['name' => 'Baraka Host']);

    $this->actingAs($host)
        ->post(route('wallet.top-ups.store'), [
            'amount' => 10000,
            'method' => PaymentMethod::AirtelMoney->value,
            'reference' => 'AIRTELTOP01',
            'payer_phone' => '0712000000',
        ])
        ->assertRedirect(route('wallet.index'));

    Queue::assertPushed(SendVerificationSms::class, function (SendVerificationSms $job) use ($admin): bool {
        $expected = trans_choice(
            ':app: :count top-up is waiting for confirmation.|:app: :count top-ups are waiting for confirmation.',
            1,
            ['app' => config('app.product_name'), 'count' => 1],
        );

        return $job->phone === $admin->phone
            && str_contains($job->text, $expected)
            && str_contains($job->text, 'Baraka Host')
            && str_contains($job->text, '10,000');
    });
});

test('the super admin header shows the new demo count on the envelope', function () {
    $admin = User::factory()->superAdmin()->create();

    DemoRequest::factory()->create([
        'name' => 'Asha Demo',
        'email' => 'asha-demo@example.com',
        'phone' => '+255712300001',
    ]);
    DemoRequest::factory()->create([
        'name' => 'Juma Demo',
        'email' => 'juma-demo@example.com',
        'phone' => '+255712300002',
    ]);
    DemoRequest::factory()->create([
        'name' => 'Old Demo',
        'email' => 'old-demo@example.com',
        'phone' => '+255712300003',
        'created_at' => now()->subDays(8),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-emca-demo-count', false)
        ->assertSee('>2</span>', false)
        ->assertDontSee('data-emca-topup-count', false);
});

test('the super admin header hides demo and top-up counts when nothing is new', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('data-emca-demo-count', false)
        ->assertDontSee('data-emca-topup-count', false)
        ->assertDontSee('emca-header-badge', false);
});
