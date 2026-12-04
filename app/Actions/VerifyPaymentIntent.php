<?php

namespace App\Actions;

use App\Models\PaymentIntent;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use App\TopUpStatus;
use App\WalletEntryType;
use Illuminate\Support\Facades\DB;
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
     * @param  array<string, mixed>  $payload
     */
    public function handle(PaymentIntent $intent, array $payload = [], bool $force = false): PaymentIntent
    {
        $locked = PaymentIntent::query()->with(['topUpRequest.user', 'event.user', 'package', 'user'])->findOrFail($intent->id);

        if ($locked->isPaid()) {
            return $locked;
        }

        if (! $force && ! $this->payloadLooksPaid($payload)) {
            $locked->forceFill([
                'status' => PaymentIntentStatus::Failed,
                'provider_payload' => $payload,
            ])->save();

            throw ValidationException::withMessages([
                'payment' => __('Payment was not confirmed by the gateway.'),
            ]);
        }

        return DB::transaction(function () use ($intent, $payload): PaymentIntent {
            $locked = PaymentIntent::query()->with(['topUpRequest.user', 'event.user', 'package', 'user'])->lockForUpdate()->findOrFail($intent->id);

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
    private function payloadLooksPaid(array $payload): bool
    {
        $status = strtolower((string) ($payload['status'] ?? $payload['payment_status'] ?? ''));

        if (in_array($status, ['paid', 'success', 'successful', 'completed'], true)) {
            return true;
        }

        $secret = (string) config('emca.payments.webhook_secret', '');
        $provided = (string) ($payload['signature'] ?? '');

        return $secret !== '' && hash_equals($secret, $provided);
    }
}
