<?php

namespace App\Http\Controllers;

use App\Actions\NotifyHostGuestPledgePaid;
use App\Http\Requests\ReportGuestPledgePaidRequest;
use App\Models\Guest;
use App\PledgeStatus;
use App\Support\EventContributionAccounts;
use App\Support\EventPledgeGate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class GuestPledgeClaimController extends Controller
{
    public function show(string $claimToken): View
    {
        $guest = $this->guest($claimToken);
        $event = $guest->event;
        $pledge = $guest->pledges()->with('tier')->latest('id')->first();

        return view('events.pledge-claim', [
            'guest' => $guest,
            'event' => $event,
            'pledge' => $pledge,
            'cardReady' => $guest->cardIsIssued(),
            'payAccounts' => EventContributionAccounts::filled($event),
        ]);
    }

    public function reportPaid(
        ReportGuestPledgePaidRequest $request,
        string $claimToken,
        NotifyHostGuestPledgePaid $notifyHost,
    ): RedirectResponse {
        $guest = $this->guest($claimToken);
        $event = $guest->event;
        $pledge = $guest->pledges()->latest('id')->first();

        if ($pledge === null) {
            return back()->withErrors(['pledge' => __('No pledge was found for this registration.')]);
        }

        if ($pledge->status === PledgeStatus::Received && $guest->cardIsIssued()) {
            return redirect()
                ->route('invitations.show', $guest->token)
                ->with('status', __('Your invitation card is ready.'));
        }

        if ($pledge->guest_reported_paid_at === null) {
            $pledge->forceFill(['guest_reported_paid_at' => now()])->save();
            $notifyHost->handle($event, $guest, $pledge);
        }

        return redirect()
            ->route('events.pledge-claim.show', $guest->claim_token)
            ->with('status', __('Thanks. The host has been notified. Your card will appear here after they confirm payment.'));
    }

    private function guest(string $claimToken): Guest
    {
        $guest = Guest::query()->where('claim_token', $claimToken)->firstOrFail();
        $event = $guest->event;

        abort_unless($event !== null && EventPledgeGate::requiresPaidPledge($event), 404);

        return $guest->load('event');
    }
}
