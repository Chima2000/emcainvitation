<?php

namespace App\Http\Middleware;

use App\Actions\ContinueHostRegistration;
use App\Models\User;
use App\Support\SystemSettings;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionIsActive
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user instanceof User
            && ! $user->isSuperAdmin()
            && ! $user->isLead()
            && $request->session()->get(ContinueHostRegistration::PendingSignIn)
            && SystemSettings::subscriptionRequired()
        ) {
            return redirect()->route('subscription.index');
        }

        if (
            $user instanceof User
            && ! $user->isSuperAdmin()
            && ! $user->hasActiveSubscription()
            && SystemSettings::subscriptionRequired()
        ) {
            if ($user->isLead()) {
                return $this->redirectKeepingStatus(
                    'become-host.create',
                    __('Your trial has ended. Register as a host, then choose a subscription.'),
                );
            }

            return $this->redirectKeepingStatus(
                'subscription.index',
                __('Your account is inactive. Choose a subscription to keep using your dashboard.'),
            );
        }

        return $next($request);
    }

    private function redirectKeepingStatus(string $route, string $fallback): RedirectResponse
    {
        $status = session('status');

        return redirect()
            ->route($route)
            ->with('status', is_string($status) && $status !== '' ? $status : $fallback);
    }
}
