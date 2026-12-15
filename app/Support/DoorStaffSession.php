<?php

namespace App\Support;

use App\Models\Guest;
use Illuminate\Http\Request;

class DoorStaffSession
{
    public static function isVerified(Request $request, string $token): bool
    {
        return $request->session()->get(self::key($token)) === true;
    }

    public static function markVerified(Request $request, string $token): void
    {
        $request->session()->put(self::key($token), true);
    }

    public static function forget(Request $request, string $token): void
    {
        $request->session()->forget(self::key($token));
    }

    public static function otpSubject(Guest $staff): ?string
    {
        return $staff->internationalPhone();
    }

    public static function maskedPhone(Guest $staff): string
    {
        $phone = trim((string) $staff->phone);

        if ($phone === '') {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) < 4) {
            return '****';
        }

        return substr($digits, 0, 2).str_repeat('*', max(0, strlen($digits) - 4)).substr($digits, -2);
    }

    private static function key(string $token): string
    {
        return 'door_verified.'.sha1($token);
    }
}
