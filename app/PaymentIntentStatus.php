<?php

namespace App;

enum PaymentIntentStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('labels.payment_intent_statuses.'.$this->value);
    }
}
