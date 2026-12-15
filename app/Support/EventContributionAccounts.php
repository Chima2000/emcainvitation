<?php

namespace App\Support;

use App\Models\Event;

class EventContributionAccounts
{
    /**
     * Host payout channels guests can use for contributions (not Emca wallet top-up).
     *
     * @var list<string>
     */
    public const array Channels = [
        'mpesa',
        'airtel_money',
        'mixx_by_yas',
        'halopesa',
        'crdb',
        'nmb',
    ];

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'mpesa' => __('M-Pesa (Vodacom)'),
            'airtel_money' => __('Airtel Money'),
            'mixx_by_yas' => __('Mixx by Yas'),
            'halopesa' => __('HaloPesa (Halotel)'),
            'crdb' => __('CRDB Bank'),
            'nmb' => __('NMB Bank'),
        ];
    }

    public static function label(string $channel): string
    {
        return self::labels()[$channel] ?? $channel;
    }

    /**
     * @param  array<string, mixed>|null  $accounts
     * @return array<string, string>
     */
    public static function normalize(?array $accounts): array
    {
        $normalized = [];

        foreach (self::Channels as $channel) {
            $value = trim((string) ($accounts[$channel] ?? ''));

            if ($value !== '') {
                $normalized[$channel] = mb_substr($value, 0, 160);
            }
        }

        return $normalized;
    }

    /**
     * Filled accounts for guest-facing display.
     *
     * @return array<string, string>
     */
    public static function filled(Event $event): array
    {
        return self::normalize(
            is_array($event->contribution_pay_accounts) ? $event->contribution_pay_accounts : null
        );
    }

    public static function brandTint(string $channel): string
    {
        return match ($channel) {
            'mpesa' => '#e8f7ea',
            'airtel_money' => '#fde8ea',
            'mixx_by_yas' => '#fff6cc',
            'halopesa' => '#ffe8d6',
            'crdb', 'nmb' => '#e7f3ec',
            default => '#f5f5f5',
        };
    }

    public static function brandAccent(string $channel): string
    {
        return match ($channel) {
            'mpesa' => '#39b54a',
            'airtel_money' => '#ed1c24',
            'mixx_by_yas' => '#f5c400',
            'halopesa' => '#f36c00',
            'crdb', 'nmb' => '#0b8f4d',
            default => '#6c757d',
        };
    }
}
