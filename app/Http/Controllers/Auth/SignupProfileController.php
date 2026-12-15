<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreSignupProfileRequest;
use App\Support\ChosenSubscriptionPlan;
use App\Support\PendingHostSignup;
use App\Support\WorldLocations;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SignupProfileController extends Controller
{
    public function edit(Request $request, PendingHostSignup $pendingHostSignup): View|RedirectResponse
    {
        if ($pendingHostSignup->details($request) === null) {
            return redirect()->route('register');
        }

        if (! $pendingHostSignup->isVerified($request)) {
            return redirect()->route('register.verify');
        }

        $profile = $pendingHostSignup->profile($request) ?? [];

        return view('auth.signup-profile', [
            'draft' => (object) [
                'country' => $profile['country'] ?? null,
                'region' => $profile['region'] ?? null,
                'district' => $profile['district'] ?? null,
                'ward' => $profile['ward'] ?? null,
                'street' => $profile['street'] ?? null,
                'address_line' => $profile['address_line'] ?? null,
            ],
        ]);
    }

    public function update(
        StoreSignupProfileRequest $request,
        PendingHostSignup $pendingHostSignup,
        ChosenSubscriptionPlan $chosenSubscriptionPlan,
    ): RedirectResponse {
        if (! $pendingHostSignup->isVerified($request) || $pendingHostSignup->details($request) === null) {
            return redirect()->route('register');
        }

        $pendingHostSignup->rememberProfile($request, WorldLocations::normalize($request->validated()));

        $period = $chosenSubscriptionPlan->period($request);

        return redirect()
            ->route('register.subscription', array_filter(['period' => $period?->value]))
            ->with('status', __('Location saved. Pay for a subscription to create your account.'));
    }
}
