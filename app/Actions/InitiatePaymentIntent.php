<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Package;
use App\Models\PaymentIntent;
use App\Models\TopUpRequest;
use App\Models\User;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use App\Payments\PaymentGateway;
use App\PaymentStatus;
use Illuminate\Support\Str;

class InitiatePaymentIntent
{
    public function __construct(private PaymentGateway $gateway) {}

    /**
     * @param  array<string, mixed>  $meta
     */
    public function forTopUp(User $user, TopUpRequest $topUp, array $meta = []): PaymentIntent
    {
        return $this->create(
            user: $user,
            purpose: PaymentIntentPurpose::WalletTopUp,
            amount: $topUp->amount,
            topUp: $topUp,
            meta: $meta,
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function forPackage(User $user, Event $event, Package $package, array $meta = []): PaymentIntent
    {
        $amount = max(0, $package->price - (int) $event->package_price_paid);

        $intent = $this->create(
            user: $user,
            purpose: PaymentIntentPurpose::PackagePurchase,
            amount: $amount,
            event: $event,
            package: $package,
            meta: $meta,
        );

        $event->forceFill([
            'payment_status' => PaymentStatus::Pending,
        ])->save();

        return $intent;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function create(
        User $user,
        PaymentIntentPurpose $purpose,
        int $amount,
        ?Event $event = null,
        ?TopUpRequest $topUp = null,
        ?Package $package = null,
        array $meta = [],
    ): PaymentIntent {
        $reference = 'pi_'.Str::lower(Str::random(20));

        $intent = PaymentIntent::query()->create([
            'user_id' => $user->id,
            'event_id' => $event?->id,
            'top_up_request_id' => $topUp?->id,
            'package_id' => $package?->id,
            'purpose' => $purpose,
            'provider' => $this->gateway->name(),
            'provider_reference' => $reference,
            'checkout_url' => null,
            'amount' => $amount,
            'currency' => 'TZS',
            'status' => PaymentIntentStatus::Pending,
            'meta' => $meta,
        ]);

        $intent->forceFill([
            'checkout_url' => $this->gateway->checkoutUrl($intent),
        ])->save();

        return $intent->refresh();
    }
}
