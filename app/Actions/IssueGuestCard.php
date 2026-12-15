<?php

namespace App\Actions;

use App\Models\Guest;
use Illuminate\Support\Str;

class IssueGuestCard
{
    public function handle(Guest $guest): Guest
    {
        if ($guest->cardIsIssued()) {
            return $guest;
        }

        $guest->forceFill([
            'serial' => $guest->serial ?: $this->uniqueSerial(),
            'token' => $guest->token ?: Str::random(40),
            'card_issued_at' => now(),
        ])->save();

        return $guest->refresh();
    }

    private function uniqueSerial(): string
    {
        do {
            $serial = 'EM-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (Guest::query()->where('serial', $serial)->exists());

        return $serial;
    }
}
