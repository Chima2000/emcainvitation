<?php

namespace App\Actions;

use App\Models\PaymentIntent;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use App\Payments\GatewayWebhookResult;
use App\PaymentStatus;
use App\TopUpStatus;
use App\WalletEntryType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VerifyPaymentIntent
{
    public function __construct(
        private ReviewTopUp $reviewTopUp,
        private PurchasePackage $purchasePackage,
        private RecordWalletEntry $recordWalletEntry,
    ) {}

    /**
     * Mark a gateway payment as paid and apply wallet/package side effects once.
     *
     * Prefer {@see handleVerified()} for webhook paths that already authenticated via PaymentGateway.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(PaymentIntent $intent, array $payload = [], bool $force = false): PaymentIntent
    {
        if ($force) {
            return $this->applyPaid($intent, $payload);
        }

        $status = strtolower((string) ($payload['status'] ?? $payload['payment_status'] ?? ''));
        $paid = in_array($status, ['paid', 'success', 'successful', 'completed'], true);

        $amount = array_key_exists('amount', $payload) ? (int) $payload['amount'] : null;
        $currency = isset($payload['currency']) ? strtoupper((string) $payload['currency']) : null;

        return $this->handleVerified($intent, new GatewayWebhookResult(
            paid: $paid,
            providerReference: isset($payload['provider_reference']) ? (string) $payload['provider_reference'] : null,
            amount: $amount,
            currency: $currency,
            payload: $payload,
        ));
    }

    /**
     * Apply a gateway-parsed webhook result (caller must authenticate the webhook first).
     */
    public function handleVerified(PaymentIntent $intent, GatewayWebhookResult $result): PaymentIntent
    {
        $locked = PaymentIntent::query()->with(['topUpRequest.user', 'event.user', 'package', 'user'])->findOrFail($intent->id);

        if ($locked->isPaid()) {
            return $locked;
        }

        Log::info('payment_intent.webhook', [
            'provider_reference' => $locked->provider_reference,
            'purpose' => $locked->purpose?->value,
            'paid' => $result->paid,
            'payload_amount' => $result->amount,
            'payload_currency' => $result->currency,
        ]);

        if ($result->providerReference !== null
            && $result->providerReference !== ''
            && $result->providerReference !== $locked->provider_reference) {
            throw ValidationException::withMessages([
                'payment' => __('Payment reference does not match this intent.'),
            ]);
        }

        if ($result->amount !== null && $result->amount !== (int) $locked->amount) {
            $this->markFailed($locked, $result->payload);

            throw ValidationException::withMessages([
                'payment' => __('Payment amount does not match this intent.'),
            ]);
        }

        if ($result->currency !== null
            && $result->currency !== ''
            && strtoupper($result->currency) !== strtoupper((string) $locked->currency)) {
            $this->markFailed($locked, $result->payload);

            throw ValidationException::withMessages([
                'payment' => __('Payment currency does not match this intent.'),
            ]);
        }

        if (! $result->paid) {
            $this->markFailed($locked, $result->payload);

            throw ValidationException::withMessages([
                'payment' => __('Payment was not confirmed by the gateway.'),
            ]);
        }

        return $this->applyPaid($locked, $result->payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyPaid(PaymentIntent $intent, array $payload): PaymentIntent
    {
        $locked = PaymentIntent::query()->with(['topUpRequest.user', 'event.user', 'package', 'user'])->findOrFail($intent->id);

        if ($locked->isPaid()) {
            return $locked;
        }

        return DB::transaction(function () use ($locked, $payload): PaymentIntent {
            $locked = PaymentIntent::query()->with(['topUpRequest.user', 'event.user', 'package', 'user'])->lockForUpdate()->findOrFail($locked->id);

            if ($locked->isPaid()) {
                return $locked;
            }

            if ($locked->purpose === PaymentIntentPurpose::WalletTopUp) {
                $topUp = $locked->topUpRequest;

                if ($topUp === null || $topUp->status !== TopUpStatus::Pending) {
                    throw ValidationException::withMessages([
                        'payment' => __('This top-up can no longer be credited.'),
                    ]);
                }

                $this->reviewTopUp->approve($topUp, $locked->user, __('Gateway verified payment.'));
            }

            if ($locked->purpose === PaymentIntentPurpose::PackagePurchase) {
                $event = $locked->event;
                $package = $locked->package;

                if ($event === null || $package === null) {
                    throw ValidationException::withMessages([
                        'payment' => __('Package payment is incomplete.'),
                    ]);
                }

                if ($locked->amount > 0) {
                    $this->recordWalletEntry->handle(
                        $locked->user,
                        WalletEntryType::TopUp,
                        $locked->amount,
                        __('Gateway package payment for :event', ['event' => $event->title]),
                        [
                            'payment_intent_id' => $locked->id,
                            'event_id' => $event->id,
                        ],
                    );
                }

                $this->purchasePackage->handle($event, $package);
            }

            $locked->forceFill([
                'status' => PaymentIntentStatus::Paid,
                'verified_at' => now(),
                'provider_payload' => $payload,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markFailed(PaymentIntent $intent, array $payload): void
    {
        $intent->forceFill([
            'status' => PaymentIntentStatus::Failed,
            'provider_payload' => $payload,
        ])->save();

        if ($intent->purpose === PaymentIntentPurpose::PackagePurchase && $intent->event_id) {
            $intent->loadMissing('event');
            $intent->event?->forceFill([
                'payment_status' => PaymentStatus::Failed,
            ])->save();
        }
    }
}
