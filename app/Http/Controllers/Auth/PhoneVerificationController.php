<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterHost;
use App\Actions\SendVerificationCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyPhoneRequest;
use App\Models\User;
use App\Support\OneTimeCode;
use App\Support\PendingHostSignup;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class PhoneVerificationController extends Controller
{
    public function show(Request $request, PendingHostSignup $pendingHostSignup): View|RedirectResponse
    {
        $pending = $pendingHostSignup->details($request);

        if ($pending === null) {
            return redirect()->route('register');
        }

        return view('auth.verify-phone', [
            'phone' => $pending['phone'],
            'minutes' => SystemSettings::codeLifetimeMinutes(),
        ]);
    }

    public function store(
        VerifyPhoneRequest $request,
        OneTimeCode $oneTimeCode,
        RegisterHost $registerHost,
        PendingHostSignup $pendingHostSignup,
    ): RedirectResponse {
        $pending = $pendingHostSignup->details($request);

        if ($pending === null) {
            return redirect()->route('register');
        }

        if (! $oneTimeCode->verify(SendVerificationCode::Registration, $pending['phone'], $request->validated('code'))) {
            return back()->withErrors(['code' => __('That code is wrong or has expired. Check the SMS or ask for a new code.')]);
        }

        if (User::query()->where('phone', $pending['phone'])->orWhere('email', $pending['email'])->exists()) {
            $pendingHostSignup->forget($request);

            return redirect()->route('login')->withErrors(['phone' => __('An account with this phone number or email already exists. Sign in instead.')]);
        }

        if (PendingHostSignup::paymentRequiredBeforeAccount()) {
            $pendingHostSignup->markVerified($request);

            return redirect()
                ->route('register.profile')
                ->with('status', __('Your phone number is verified. Add your location, then pay to create your account.'));
        }

        $user = $registerHost->handle($pending, phoneVerified: true);

        $pendingHostSignup->forget($request);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('status', __('Your phone number is verified and your account is active.'));
    }

    public function resend(Request $request, SendVerificationCode $sendVerificationCode, PendingHostSignup $pendingHostSignup): RedirectResponse
    {
        $pending = $pendingHostSignup->details($request);

        if ($pending === null) {
            return redirect()->route('register');
        }

        $throttleKey = 'register-code:'.$pending['phone'];

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            return back()->withErrors(['code' => __('Please wait :seconds seconds before asking for another code.', [
                'seconds' => RateLimiter::availableIn($throttleKey),
            ])]);
        }

        if (! $sendVerificationCode->handle(SendVerificationCode::Registration, $pending['phone'], $pending['first_name'])) {
            return back()->withErrors(['code' => __('We could not send the SMS code to this number. Check the number and try again.')]);
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->with('status', __('A new code is on its way.'));
    }
}
