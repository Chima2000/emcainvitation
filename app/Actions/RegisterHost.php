<?php

namespace App\Actions;

use App\Models\User;
use App\UserRole;

class RegisterHost
{
    /**
     * @param  array{first_name: string, last_name: string, phone: string, email: string, password: string}  $details  The password is already hashed.
     * @param  array<string, string|null>  $profile
     */
    public function handle(array $details, bool $phoneVerified, array $profile = []): User
    {
        $user = User::query()->create([
            ...$details,
            ...$profile,
            'name' => trim($details['first_name'].' '.$details['last_name']),
            'role' => UserRole::Host,
            'profile_completed_at' => $profile === [] ? null : now(),
        ]);

        if ($phoneVerified) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        return $user;
    }
}
