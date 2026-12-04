<?php

namespace App\Actions;

use App\Exceptions\CanvaException;
use App\Models\User;
use App\Support\CanvaClient;
use Illuminate\Support\Carbon;

class StoreCanvaTokens
{
    public function __construct(public CanvaClient $canva) {}

    /**
     * @param  array{access_token: string, refresh_token?: string, expires_in: int|string}  $tokens
     */
    public function handle(User $user, array $tokens): void
    {
        $user->forceFill([
            'canva_access_token' => $tokens['access_token'],
            'canva_refresh_token' => $tokens['refresh_token'] ?? $user->canva_refresh_token,
            'canva_token_expires_at' => Carbon::now()->addSeconds(max(60, (int) $tokens['expires_in'] - 60)),
        ])->save();
    }

    public function accessToken(User $user): string
    {
        if (! filled($user->canva_access_token)) {
            throw CanvaException::notConnected();
        }

        if ($user->canva_token_expires_at instanceof Carbon && $user->canva_token_expires_at->isFuture()) {
            return (string) $user->canva_access_token;
        }

        if (! filled($user->canva_refresh_token)) {
            throw CanvaException::notConnected();
        }

        $tokens = $this->canva->refreshAccessToken((string) $user->canva_refresh_token);
        $this->handle($user, $tokens);

        return (string) $user->fresh()?->canva_access_token;
    }
}
