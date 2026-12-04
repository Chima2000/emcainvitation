<?php

namespace App;

enum PaymentIntentPurpose: string
{
    case WalletTopUp = 'wallet_top_up';
    case PackagePurchase = 'package_purchase';

    public function label(): string
    {
        return __('labels.payment_intent_purposes.'.$this->value);
    }
}
