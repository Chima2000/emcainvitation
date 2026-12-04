<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile siteverify helper for sign-in protection.
 */
class CloudflareTurnstile
{
    public const string SiteverifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isConfigured(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');

        return filled($siteKey) ? (string) $siteKey : null;
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        if (! $this->isConfigured()) {
            return true;
        }

        if ($token === '') {
            return false;
        }

        $payload = [
            'secret' => config('services.turnstile.secret_key'),
            'response' => $token,
        ];

        if (filled($remoteIp)) {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->acceptJson()
                ->post(self::SiteverifyUrl, $payload);
        } catch (\Throwable $exception) {
            Log::warning('Cloudflare Turnstile verification failed to reach Cloudflare.', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Cloudflare Turnstile siteverify returned an HTTP error.', [
                'status' => $response->status(),
            ]);

            return false;
        }

        return (bool) $response->json('success');
    }
}
