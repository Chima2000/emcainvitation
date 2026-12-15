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

        $event = $guest->event;
        $wishes = $event->moduleEnabled('guestbook')
            ? $event->wishes()->with(['guest:id,name'])->latest()->limit(20)->get()
            : collect();
        $giftItems = $event->moduleEnabled('gift_registry')
            ? $event->giftRegistryItems()->with('claims')->orderBy('sort_order')->orderBy('id')->get()
            : collect();

        return view('invitations.show', [
            'guest' => $guest,
            'event' => $event,
            'wishes' => $wishes,
            'giftItems' => $giftItems,
        ]);
    }

    public function rsvp(RsvpRequest $request, string $token): RedirectResponse
    {
        // Honeypot: pretend success so bots cannot probe tokens.
        if (filled($request->input('website'))) {
            return redirect()
                ->route('invitations.show', $token)
                ->with('status', __('Your reply has been saved. The host can see it now.'));
        }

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

            if ($event->meal_preferences_enabled) {
                $guest->meal_preference = $request->filled('meal_preference')
                    ? $request->string('meal_preference')->trim()->toString()
                    : null;
            }
        } else {
            $guest->meal_preference = null;
        }

        $guest->save();

        return redirect()
            ->route('invitations.show', $guest->token)
            ->with('status', __('Your reply has been saved. The host can see it now.'));
    }

    private function guest(string $token): Guest
    {
        $guest = Guest::query()->where('token', $token)->firstOrFail();

        abort_unless($guest->event?->acceptsPublicInvites() ?? false, 404);
        abort_unless($guest->invitationIsPublic(), 404);

        return $guest;
    }
}
