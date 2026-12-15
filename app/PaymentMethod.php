<?php

namespace App;

enum PaymentMethod: string
{
    case Mpesa = 'mpesa';
    case AirtelMoney = 'airtel_money';
    case MixxByYas = 'mixx_by_yas';
    case HaloPesa = 'halopesa';
    case Bank = 'bank';

    public function label(): string
    {
        return __('labels.payment_methods.'.$this->value);
    }

    public function logo(): string
    {
        return asset(match ($this) {
            self::Mpesa => 'images/payments/mpesa.png',
            self::AirtelMoney => 'images/payments/airtel-money.png',
            self::MixxByYas => 'images/payments/mixx-by-yas.png',
            self::HaloPesa => 'images/payments/halopesa.png',
            self::Bank => 'images/payments/crdb-bank.png',
        });
    }

    /**
     * Soft brand wash behind the payment card.
     */
    public function brandTint(): string
    {
        return match ($this) {
            self::Mpesa => '#e8f7ea',
            self::AirtelMoney => '#fde8ea',
            self::MixxByYas => '#fff6cc',
            self::HaloPesa => '#ffe8d6',
            self::Bank => '#e7f3ec',
        };
    }

    /**
     * Stronger brand accent for selected/hover borders.
     */
    public function brandAccent(): string
    {
        return match ($this) {
            self::Mpesa => '#39b54a',
            self::AirtelMoney => '#ed1c24',
            self::MixxByYas => '#f5c400',
            self::HaloPesa => '#f36c00',
            self::Bank => '#0b8f4d',
        };
    }

    public function payTo(): ?string
    {
        $account = config('emca.payment_accounts.'.$this->value);

        return is_string($account) && $account !== '' ? $account : null;
    }
}
