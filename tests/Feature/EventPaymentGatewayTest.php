<?php

use App\Actions\InitiatePaymentIntent;
use App\Actions\VerifyPaymentIntent;
use App\Models\Event;
use App\Models\Package;
use App\Models\PaymentIntent;
use App\Models\TopUpRequest;
use App\Models\User;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use App\PaymentMethod;
use App\Payments\ManualPaymentGateway;
use App\Payments\PaymentGateway;
use App\Payments\SimulatedPaymentGateway;
use App\PaymentStatus;
use App\Support\EventPublishChecklist;
use App\TopUpStatus;
use Illuminate\Support\Facades\Artisan;

test('payment gateway binding follows emca provider config', function () {
    config(['emca.payments.provider' => 'manual']);
    expect(app(PaymentGateway::class))->toBeInstanceOf(ManualPaymentGateway::class);

    app()->forgetInstance(PaymentGateway::class);
    config(['emca.payments.provider' => 'simulated']);
    expect(app(PaymentGateway::class))->toBeInstanceOf(SimulatedPaymentGateway::class);
});

test('forged webhook without signature is rejected and leaves intent pending', function () {
    $host = User::factory()->create(['wallet_balance' => 0]);
    $topUp = TopUpRequest::factory()->for($host)->create([
        'amount' => 10000,
        'method' => PaymentMethod::Mpesa,
        'status' => TopUpStatus::Pending,
    ]);
    $intent = PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'top_up_request_id' => $topUp->id,
        'amount' => 10000,
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_forge_reject',
    ]);

    $this->post(route('payments.webhook'), [
        'provider_reference' => 'pi_forge_reject',
        'status' => 'paid',
        'signature' => 'not-the-secret',
    ])->assertForbidden();

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Pending)
        ->and($host->refresh()->wallet_balance)->toBe(0)
        ->and($topUp->refresh()->status)->toBe(TopUpStatus::Pending);
});

test('webhook without signature is rejected', function () {
    $host = User::factory()->create();
    PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'amount' => 5000,
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_no_sig',
    ]);

    $this->post(route('payments.webhook'), [
        'provider_reference' => 'pi_no_sig',
        'status' => 'failed',
    ])->assertForbidden();
});

test('replayed paid webhook is idempotent', function () {
    $host = User::factory()->create(['wallet_balance' => 0]);
    $topUp = TopUpRequest::factory()->for($host)->create([
        'amount' => 15000,
        'method' => PaymentMethod::Mpesa,
        'status' => TopUpStatus::Pending,
        'reference' => 'REPLAY1',
    ]);
    $intent = PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'top_up_request_id' => $topUp->id,
        'amount' => 15000,
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_replay_1',
    ]);

    $payload = [
        'provider_reference' => 'pi_replay_1',
        'status' => 'paid',
        'amount' => 15000,
        'currency' => 'TZS',
        'signature' => config('emca.payments.webhook_secret'),
    ];

    $this->post(route('payments.webhook'), $payload)->assertOk();
    $this->post(route('payments.webhook'), $payload)->assertOk();

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Paid)
        ->and($host->refresh()->wallet_balance)->toBe(15000)
        ->and($topUp->refresh()->status)->toBe(TopUpStatus::Approved);
});

test('webhook amount mismatch is rejected and marks intent failed', function () {
    $host = User::factory()->create(['wallet_balance' => 0]);
    $topUp = TopUpRequest::factory()->for($host)->create([
        'amount' => 20000,
        'status' => TopUpStatus::Pending,
    ]);
    $intent = PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'top_up_request_id' => $topUp->id,
        'amount' => 20000,
        'currency' => 'TZS',
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_amount_mismatch',
    ]);

    $this->post(route('payments.webhook'), [
        'provider_reference' => 'pi_amount_mismatch',
        'status' => 'paid',
        'amount' => 1,
        'currency' => 'TZS',
        'signature' => config('emca.payments.webhook_secret'),
    ])->assertStatus(422);

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Failed)
        ->and($host->refresh()->wallet_balance)->toBe(0)
        ->and($topUp->refresh()->status)->toBe(TopUpStatus::Pending);
});

test('package payment intent sets event payment_status pending then paid', function () {
    $host = User::factory()->create(['wallet_balance' => 0]);
    $event = Event::factory()->for($host)->create(['payment_status' => PaymentStatus::Unpaid]);
    $package = Package::factory()->create(['price' => 50000, 'guest_limit' => 100]);

    $intent = app(InitiatePaymentIntent::class)->forPackage($host, $event, $package);

    expect($intent->status)->toBe(PaymentIntentStatus::Pending)
        ->and($intent->purpose)->toBe(PaymentIntentPurpose::PackagePurchase)
        ->and($event->refresh()->payment_status)->toBe(PaymentStatus::Pending);

    $this->post(route('payments.webhook'), [
        'provider_reference' => $intent->provider_reference,
        'status' => 'paid',
        'amount' => 50000,
        'currency' => 'TZS',
        'signature' => config('emca.payments.webhook_secret'),
    ])->assertOk();

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Paid)
        ->and($event->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($event->package_id)->toBe($package->id)
        ->and($host->refresh()->wallet_balance)->toBe(0);
});

test('failed package webhook sets event payment_status failed', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create(['payment_status' => PaymentStatus::Pending]);
    $package = Package::factory()->create(['price' => 12000]);
    $intent = PaymentIntent::factory()->for($host)->create([
        'purpose' => PaymentIntentPurpose::PackagePurchase,
        'event_id' => $event->id,
        'package_id' => $package->id,
        'amount' => 12000,
        'currency' => 'TZS',
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_pkg_fail',
    ]);

    $this->post(route('payments.webhook'), [
        'provider_reference' => 'pi_pkg_fail',
        'status' => 'failed',
        'signature' => config('emca.payments.webhook_secret'),
    ])->assertStatus(422);

    expect($intent->refresh()->status)->toBe(PaymentIntentStatus::Failed)
        ->and($event->refresh()->payment_status)->toBe(PaymentStatus::Failed);
});

test('publish checklist marks required fields', function () {
    $items = EventPublishChecklist::items(null, [
        'title' => 'Harusi',
        'type' => 'wedding',
        'event_date' => '2026-12-20',
        'venue' => 'Moshi',
    ]);

    expect(EventPublishChecklist::requiredReady($items))->toBeTrue()
        ->and(collect($items)->firstWhere('key', 'package')['ready'])->toBeFalse();

    $incomplete = EventPublishChecklist::items(null, ['title' => 'Only title']);

    expect(EventPublishChecklist::requiredReady($incomplete))->toBeFalse();
});

test('payments reverify pending reports stale intents', function () {
    $host = User::factory()->create();
    PaymentIntent::factory()->for($host)->create([
        'status' => PaymentIntentStatus::Pending,
        'provider_reference' => 'pi_stale_old',
        'created_at' => now()->subDays(2),
    ]);

    Artisan::call('payments:reverify-pending', ['--hours' => 24]);

    expect(Artisan::output())->toContain('pi_stale_old');
});

test('verify payment intent action remains idempotent when already paid', function () {
    $host = User::factory()->create(['wallet_balance' => 1000]);
    $topUp = TopUpRequest::factory()->for($host)->create([
        'amount' => 1000,
        'status' => TopUpStatus::Approved,
        'reference' => 'ALREADYPAID2',
    ]);
    $intent = PaymentIntent::factory()->for($host)->paid()->create([
        'purpose' => PaymentIntentPurpose::WalletTopUp,
        'top_up_request_id' => $topUp->id,
        'amount' => 1000,
        'provider_reference' => 'pi_already_paid_2',
    ]);

    $result = app(VerifyPaymentIntent::class)->handle($intent, ['status' => 'paid'], force: true);

    expect($result->status)->toBe(PaymentIntentStatus::Paid)
        ->and($host->refresh()->wallet_balance)->toBe(1000);
});
