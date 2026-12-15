<?php

namespace App\Payments;

final class GatewayWebhookResult
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public bool $paid,
        public ?string $providerReference = null,
        public ?int $amount = null,
        public ?string $currency = null,
        public array $payload = [],
    ) {}
}
