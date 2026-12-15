<?php

namespace App\Actions;

use App\Models\Guest;
use Illuminate\Support\Facades\DB;

class CheckInGuest
{
    /**
     * Mark a guest present the first time their card is presented.
     * Uses a row lock so two simultaneous scans cannot both succeed.
     *
     * @return array{checkedIn: bool, guest: Guest}
     */
    public function handle(Guest $guest): array
    {
        return DB::transaction(function () use ($guest): array {
            $locked = Guest::query()
                ->whereKey($guest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->checked_in_at !== null) {
                return [
                    'checkedIn' => false,
                    'guest' => $locked,
                ];
            }

            $locked->forceFill([
                'checked_in_at' => now(),
            ])->save();

            return [
                'checkedIn' => true,
                'guest' => $locked->refresh(),
            ];
        });
    }
}
