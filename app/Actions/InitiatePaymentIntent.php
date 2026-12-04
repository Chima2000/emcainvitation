<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Package;
use App\Models\PaymentIntent;
use App\Models\TopUpRequest;
use App\Models\User;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use Illuminate\Support\Str;

class InitiatePaymentIntent
{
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

        return $this->create(
            user: $user,
            purpose: PaymentIntentPurpose::PackagePurchase,
            amount: $amount,
            event: $event,
            package: $package,
            meta: $meta,
        );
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
        $provider = (string) config('emca.payments.provider', 'manual');

        return PaymentIntent::query()->create([
            'user_id' => $user->id,
            'event_id' => $event?->id,
            'top_up_request_id' => $topUp?->id,
            'package_id' => $package?->id,
            'purpose' => $purpose,
            'provider' => $provider,
            'provider_reference' => $reference,
            'checkout_url' => $this->checkoutUrl($reference),
            'amount' => $amount,
            'currency' => 'TZS',
            'status' => PaymentIntentStatus::Pending,
            'meta' => $meta,
        ]);
    }

    private function checkoutUrl(string $reference): ?string
    {
        if (config('emca.payments.provider') === 'simulated') {
            return route('payments.intents.simulate', $reference);
        }

        return null;
    }
}
