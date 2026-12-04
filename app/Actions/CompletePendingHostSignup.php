<?php

namespace App\Actions;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\PaymentMethod;
use App\SubscriptionPeriod;
use App\Support\ChosenSubscriptionPlan;
use App\Support\PendingHostSignup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompletePendingHostSignup
{
    public function __construct(
        private RegisterHost $registerHost,
        private PendingHostSignup $pendingHostSignup,
        private ChosenSubscriptionPlan $chosenSubscriptionPlan,
        private NotifyAdminsOfPendingTopUps $notifyAdminsOfPendingTopUps,
    ) {}

    /**
     * Create the host account and queue the subscription payment for confirmation.
     *
     * @param  array{method: PaymentMethod|string, reference: string, payer_phone?: string|null}  $payment
     */
    public function handle(Request $request, SubscriptionPeriod $period, array $payment): User
    {
        if (! $this->pendingHostSignup->isReadyToPay($request)) {
            throw ValidationException::withMessages([
                'period' => __('Finish registration and your location details before paying.'),
            ]);
        }

        $details = $this->pendingHostSignup->details($request);
        $profile = $this->pendingHostSignup->profile($request) ?? [];

        if ($details === null) {
            throw ValidationException::withMessages([
                'period' => __('Your registration session expired. Start again.'),
            ]);
        }

        if (User::query()->where('phone', $details['phone'])->orWhere('email', $details['email'])->exists()) {
            $this->pendingHostSignup->forget($request);

            throw ValidationException::withMessages([
                'period' => __('An account with this phone number or email already exists. Sign in instead.'),
            ]);
        }

        $plan = SubscriptionPlan::forPeriod($period);

        if (! $plan instanceof SubscriptionPlan) {
            throw ValidationException::withMessages([
                'period' => __('This subscription period is not available right now.'),
            ]);
        }

        $method = $payment['method'] instanceof PaymentMethod
            ? $payment['method']
            : PaymentMethod::from((string) $payment['method']);

        [$user, $topUp] = DB::transaction(function () use ($details, $profile, $plan, $method, $payment): array {
            $user = $this->registerHost->handle(
                $details,
                phoneVerified: true,
                profile: $profile,
            );

            $topUp = $user->topUpRequests()->create([
                'method' => $method,
                'reference' => $payment['reference'],
                'payer_phone' => $payment['payer_phone'] ?? null,
                'amount' => $plan->price,
                'subscription_period' => $plan->period,
                'note' => __('Subscription for :period', ['period' => mb_strtolower($plan->period->label())]),
            ]);

            return [$user, $topUp];
        });

        $this->pendingHostSignup->forget($request);
        $this->chosenSubscriptionPlan->forget($request);
        $this->notifyAdminsOfPendingTopUps->handle($topUp);

        Auth::login($user);
        $request->session()->regenerate();

        return $user;
    }
}
