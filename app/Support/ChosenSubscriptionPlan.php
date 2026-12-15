<?php

namespace App\Support;

use App\Models\SubscriptionPlan;
use App\SubscriptionPeriod;
use Illuminate\Http\Request;

/**
 * Remembers the host subscription plan a visitor chose on pricing until they pay.
 */
final class ChosenSubscriptionPlan
{
    public const string SessionKey = 'pending_subscription_period';

    public function rememberFromRequest(Request $request): void
    {
        if (! $request->exists('plan')) {
            return;
        }

        $period = SubscriptionPeriod::tryFrom((string) $request->query('plan', $request->input('plan')));

        if ($period instanceof SubscriptionPeriod && SubscriptionPlan::forPeriod($period) instanceof SubscriptionPlan) {
            $request->session()->put(self::SessionKey, $period->value);

            return;
        }

        $request->session()->forget(self::SessionKey);
    }

    public function period(Request $request): ?SubscriptionPeriod
    {
        $value = (string) $request->session()->get(self::SessionKey, '');
        $period = SubscriptionPeriod::tryFrom($value);

        if (! $period instanceof SubscriptionPeriod) {
            return null;
        }

        if (! SubscriptionPlan::forPeriod($period) instanceof SubscriptionPlan) {
            $this->forget($request);

            return null;
        }

        return $period;
    }

    public function subscriptionUrl(Request $request): ?string
    {
        $period = $this->period($request);

        if (! $period instanceof SubscriptionPeriod) {
            return null;
        }

        return route('subscription.index', ['period' => $period->value]);
    }

    public function forget(Request $request): void
    {
        $request->session()->forget(self::SessionKey);
    }
}
