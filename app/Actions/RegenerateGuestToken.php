<?php

namespace App\Actions;

use App\Models\Guest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegenerateGuestToken
{
    public function handle(Guest $guest): Guest
    {
        return DB::transaction(function () use ($guest): Guest {
            do {
                $token = Str::random((int) config('events.token_length', 40));
            } while (Guest::query()->where('token', $token)->exists());

            $guest->forceFill([
                'token' => $token,
                'opened_at' => null,
            ])->save();

            return $guest->refresh();
        });
    }
}
