<?php

namespace App\Http\Controllers\Auth;

use App\Actions\CompletePendingHostSignup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreSignupSubscriptionPaymentRequest;
use App\Models\SubscriptionPlan;
use App\PaymentMethod;
use App\SubscriptionPeriod;
use App\Support\ChosenSubscriptionPlan;
use App\Support\PendingHostSignup;
use App\Support\TanzanianPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SignupSubscriptionController extends Controller
{
    public function show(
        Request $request,
        PendingHostSignup $pendingHostSignup,
        ChosenSubscriptionPlan $chosenSubscriptionPlan,
    ): View|RedirectResponse {
        if ($pendingHostSignup->details($request) === null) {
            return redirect()->route('register');
        }

        if (! $pendingHostSignup->isVerified($request)) {
            return redirect()->route('register.verify');
        }

        if (! $pendingHostSignup->hasProfile($request)) {
            return redirect()->route('register.profile');
        }

        $plans = SubscriptionPlan::ordered(onlyAvailable: true);
        $details = $pendingHostSignup->details($request);
        $chosenPeriod = $chosenSubscriptionPlan->period($request)?->value;

        return view('auth.signup-subscription', [
            'plans' => $plans,
            'selectedPeriod' => old('period', $request->query('period', $chosenPeriod ?? $plans->first()?->period->value)),
            'methods' => PaymentMethod::cases(),
            'localPhone' => TanzanianPhone::toLocal($details['phone'] ?? ''),
        ]);
    }

    public function payment(
        StoreSignupSubscriptionPaymentRequest $request,
        CompletePendingHostSignup $completePendingHostSignup,
    ): RedirectResponse {
        $completePendingHostSignup->handle(
            $request,
            $request->enum('period', SubscriptionPeriod::class),
            [
                'method' => $request->enum('method', PaymentMethod::class),
                'reference' => $request->validated('reference'),
                'payer_phone' => $request->validated('payer_phone'),
            ],
        );

        return redirect()
            ->route('subscription.index')
            ->with('status', __('Thanks! Your account is created and we received your payment details. The dashboard opens as soon as we confirm the payment.'));
    }
}
