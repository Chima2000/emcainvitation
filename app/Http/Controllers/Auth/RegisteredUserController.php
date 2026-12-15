<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterHost;
use App\Actions\SendVerificationCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Support\ChosenInvitationTemplate;
use App\Support\ChosenSubscriptionPlan;
use App\Support\PendingHostSignup;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisteredUserController extends Controller
{
    public const string PendingRegistration = 'pending_registration';

    public function create(
        Request $request,
        ChosenInvitationTemplate $chosenInvitationTemplate,
        ChosenSubscriptionPlan $chosenSubscriptionPlan,
    ): View {
        $chosenInvitationTemplate->rememberFromRequest($request);
        $chosenSubscriptionPlan->rememberFromRequest($request);

        return view('auth.register', [
            'chosenPlan' => $chosenSubscriptionPlan->period($request),
        ]);
    }

    public function store(
        RegisterUserRequest $request,
        RegisterHost $registerHost,
        SendVerificationCode $sendVerificationCode,
        ChosenSubscriptionPlan $chosenSubscriptionPlan,
        PendingHostSignup $pendingHostSignup,
    ): RedirectResponse {
        $chosenSubscriptionPlan->rememberFromRequest($request);

        $details = [
            ...$request->safe()->only(['first_name', 'last_name', 'phone', 'email']),
            'password' => Hash::make($request->validated('password')),
        ];

        $deferAccount = PendingHostSignup::paymentRequiredBeforeAccount();

        if (! SystemSettings::registrationRequiresPhoneCode()) {
            if ($deferAccount) {
                $pendingHostSignup->rememberDetails($request, $details, phoneVerified: false);
                $pendingHostSignup->markVerified($request);

                return redirect()->route('register.subscription');
            }

            Auth::login($registerHost->handle($details, phoneVerified: false));
            $request->session()->regenerate();

            return redirect()
                ->route('dashboard')
                ->with('status', __('Your account is active.'));
        }

        if (! $sendVerificationCode->handle(SendVerificationCode::Registration, $details['phone'], $details['first_name'])) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['phone' => __('We could not send the SMS code to this number. Check the number and try again.')]);
        }

        $pendingHostSignup->rememberDetails($request, $details, phoneVerified: false);

        return redirect()->route('register.verify');
    }
}
