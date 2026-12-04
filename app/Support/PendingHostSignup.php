<?php

namespace App\Support;

use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Http\Request;

/**
 * Holds a new host's details in session until subscription payment creates the account.
 */
final class PendingHostSignup
{
    public const string VerifiedKey = 'pending_registration_verified';

    public const string ProfileKey = 'pending_registration_profile';

    /**
     * @param  array{first_name: string, last_name: string, phone: string, email: string, password: string}  $details
     */
    public function rememberDetails(Request $request, array $details, bool $phoneVerified = false): void
    {
        $request->session()->put(RegisteredUserController::PendingRegistration, $details);
        $request->session()->put(self::VerifiedKey, $phoneVerified);
        $request->session()->forget(self::ProfileKey);
    }

    public function markVerified(Request $request): void
    {
        $request->session()->put(self::VerifiedKey, true);
    }

    /**
     * @return array{first_name: string, last_name: string, phone: string, email: string, password: string}|null
     */
    public function details(Request $request): ?array
    {
        $pending = $request->session()->get(RegisteredUserController::PendingRegistration);

        return is_array($pending) ? $pending : null;
    }

    public function isVerified(Request $request): bool
    {
        return (bool) $request->session()->get(self::VerifiedKey, false);
    }

    /**
     * @param  array<string, string|null>  $profile
     */
    public function rememberProfile(Request $request, array $profile): void
    {
        $request->session()->put(self::ProfileKey, $profile);
    }

    /**
     * @return array<string, string|null>|null
     */
    public function profile(Request $request): ?array
    {
        $profile = $request->session()->get(self::ProfileKey);

        return is_array($profile) ? $profile : null;
    }

    public function hasProfile(Request $request): bool
    {
        return $this->profile($request) !== null;
    }

    public function isReadyToPay(Request $request): bool
    {
        return $this->details($request) !== null
            && $this->isVerified($request)
            && $this->hasProfile($request);
    }

    public function forget(Request $request): void
    {
        $request->session()->forget([
            RegisteredUserController::PendingRegistration,
            self::VerifiedKey,
            self::ProfileKey,
        ]);
    }

    public static function paymentRequiredBeforeAccount(): bool
    {
        return SystemSettings::subscriptionRequired();
    }
}
