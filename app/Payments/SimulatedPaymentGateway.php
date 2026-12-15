<?php

namespace App\Payments;

use App\Models\PaymentIntent;

class SimulatedPaymentGateway extends ManualPaymentGateway
{
    public function name(): string
    {
        return 'simulated';
    }

    public function checkoutUrl(PaymentIntent $intent): ?string
    {
        return route('payments.intents.simulate', $intent->provider_reference);
    }
}
