<?php

namespace App\Payments;

use App\Models\PaymentIntent;
use Illuminate\Http\Request;

class ManualPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function authenticateWebhook(Request $request): bool
    {
        $secret = (string) config('emca.payments.webhook_secret');

        if ($secret === '') {
            return false;
        }

        $signature = (string) ($request->input('signature') ?? $request->header('X-Payment-Signature', ''));

        return $signature !== '' && hash_equals($secret, $signature);
    }

    public function parseWebhook(array $payload): GatewayWebhookResult
    {
        $status = strtolower((string) ($payload['status'] ?? ''));
        $paidStatuses = ['paid', 'success', 'successful', 'completed'];

        $amount = isset($payload['amount']) ? (int) $payload['amount'] : null;
        $currency = isset($payload['currency']) ? strtoupper((string) $payload['currency']) : null;

        return new GatewayWebhookResult(
            paid: in_array($status, $paidStatuses, true) || $status === '',
            providerReference: isset($payload['provider_reference']) ? (string) $payload['provider_reference'] : null,
            amount: $amount,
            currency: $currency,
            payload: $payload,
        );
    }

    public function checkoutUrl(PaymentIntent $intent): ?string
    {
        return null;
    }
}
