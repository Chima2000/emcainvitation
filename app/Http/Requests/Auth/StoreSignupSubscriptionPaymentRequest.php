<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\StoreSubscriptionPaymentRequest;
use App\Support\PendingHostSignup;

class StoreSignupSubscriptionPaymentRequest extends StoreSubscriptionPaymentRequest
{
    public function authorize(): bool
    {
        return app(PendingHostSignup::class)->isReadyToPay($this);
    }
}
