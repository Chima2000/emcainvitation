<?php

namespace App\Rules;

use App\Support\CloudflareTurnstile as Turnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class CloudflareTurnstile implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $turnstile = app(Turnstile::class);

        if (! $turnstile->isConfigured()) {
            return;
        }

        $token = is_string($value) ? $value : '';

        if ($token === '' || ! $turnstile->verify($token, request()->ip())) {
            $fail(__('Please complete the Cloudflare verification.'));
        }
    }
}
