<?php

namespace App\Http\Controllers;

use App\Http\Requests\RsvpRequest;
use App\Models\Guest;
use App\RsvpStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class InvitationController extends Controller
{
    public function show(string $token): View
    {
        $guest = $this->guest($token);
        $guest->load('event.template');

        if ($guest->opened_at === null) {
            $guest->forceFill(['opened_at' => now()])->save();
        }

        return view('invitations.show', [
            'guest' => $guest,
            'event' => $guest->event,
        ]);
    }

    public function rsvp(RsvpRequest $request, string $token): RedirectResponse
    {
        $guest = $this->guest($token);
        $guest->load('event');
        $event = $guest->event;
        $status = $request->enum('rsvp_status', RsvpStatus::class);

        if (! $event->rsvpIsOpen()) {
            return redirect()
                ->route('invitations.show', $guest->token)
                ->withErrors(['rsvp_status' => __('RSVP is closed for this event.')]);
        }

        $partySize = $status === RsvpStatus::Attending
            ? $request->integer('party_size')
            : (int) $guest->party_size;

        if ($status === RsvpStatus::Attending) {
            $plusOnes = max(0, $partySize - 1);

            if (! $event->allow_plus_ones && $partySize > 1) {
                return back()->withInput()->withErrors([
                    'party_size' => __('Plus-ones are not allowed for this event.'),
                ]);
            }

            if ($event->max_plus_ones !== null && $plusOnes > $event->max_plus_ones) {
                return back()->withInput()->withErrors([
                    'party_size' => __('You can bring at most :count plus-one(s).', [
                        'count' => $event->max_plus_ones,
                    ]),
                ]);
            }

            $currentContribution = $guest->rsvp_status === RsvpStatus::Attending
                ? (int) $guest->party_size
                : 0;

            if ($event->max_attendance !== null
                && ($event->attendingHeadcount() - $currentContribution + $partySize) > $event->max_attendance
            ) {
                return back()->withInput()->withErrors([
                    'party_size' => __('This event is at capacity.'),
                ]);
            }
        }

        $guest->rsvp_status = $status;

        if ($status === RsvpStatus::Attending) {
            $guest->party_size = $partySize;
        }

        $guest->save();

        return redirect()
            ->route('invitations.show', $guest->token)
            ->with('status', __('Your reply has been saved. The host can see it now.'));
    }

    private function guest(string $token): Guest
    {
        return Guest::query()->where('token', $token)->firstOrFail();
    }
}
