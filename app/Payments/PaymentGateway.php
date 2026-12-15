<?php

namespace App\Payments;

use App\Models\PaymentIntent;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Authenticate an inbound webhook (signature / secret). Must not trust client status alone.
     */
    public function authenticateWebhook(Request $request): bool;

    /**
     * Parse a verified webhook into a structured result. Call only after authenticateWebhook succeeds.
     *
     * @param  array<string, mixed>  $payload
     */
    public function parseWebhook(array $payload): GatewayWebhookResult;

    public function checkoutUrl(PaymentIntent $intent): ?string;
}
