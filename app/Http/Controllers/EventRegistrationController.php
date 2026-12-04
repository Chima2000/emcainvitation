<?php

namespace App\Http\Controllers;

use App\Actions\IssueGuestPass;
use App\EventStatus;
use App\GuestGender;
use App\Http\Requests\StoreEventRegistrationRequest;
use App\Models\Contact;
use App\Models\Event;
use App\PledgeStatus;
use App\Support\GuestRoster;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class EventRegistrationController extends Controller
{
    public function show(string $token): View
    {
        $event = $this->event($token);

        return view('events.register', [
            'event' => $event,
            'acceptsPledges' => $event->moduleEnabled('pledges'),
        ]);
    }

    public function store(
        StoreEventRegistrationRequest $request,
        string $token,
        IssueGuestPass $issueGuestPass,
    ): RedirectResponse {
        $event = $this->event($token);
        $validated = $request->validated();
        $roster = GuestRoster::forEvent($event);

        if ($roster->conflicts($validated['name'], $validated['phone'] ?? null, $validated['email'] ?? null) !== []) {
            return back()
                ->withInput()
                ->withErrors(['name' => __('You are already on this guest list. Ask the host if you need changes.')]);
        }

        if (! $event->rsvpIsOpen()) {
            return back()
                ->withInput()
                ->withErrors(['name' => __('Registration is closed for this event.')]);
        }

        $room = $event->trialGuestsRemaining();

        if ($room === 0) {
            return back()
                ->withInput()
                ->withErrors(['name' => __('This event is not accepting more self-registrations right now.')]);
        }

        $partySize = (int) ($validated['party_size'] ?? 1);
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

        if (! $event->hasAttendanceCapacity($partySize)) {
            return back()->withInput()->withErrors([
                'party_size' => __('This event is at capacity.'),
            ]);
        }

        $guest = $issueGuestPass->handle($event, [
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'gender' => isset($validated['gender'])
                ? GuestGender::tryFrom($validated['gender'])
                : null,
            'party_size' => $partySize,
            'notes' => $validated['notes'] ?? null,
        ]);

        Contact::remember(
            $event->user,
            $guest->name,
            $guest->phone,
            $guest->email,
            $guest->gender?->value,
        );

        if ($event->moduleEnabled('pledges') && (int) ($validated['pledge_amount'] ?? 0) > 0) {
            $event->pledges()->create([
                'guest_id' => $guest->id,
                'donor_name' => $guest->name,
                'amount' => (int) $validated['pledge_amount'],
                'status' => PledgeStatus::Pending,
                'notes' => $validated['pledge_notes'] ?? null,
            ]);
        }

        return redirect()
            ->route('invitations.show', $guest->token)
            ->with('status', __('You are on the list. Keep this card for the door.'));
    }

    private function event(string $token): Event
    {
        return Event::query()
            ->where('registration_token', $token)
            ->whereIn('status', [EventStatus::Published, EventStatus::PendingReview, EventStatus::Draft])
            ->firstOrFail();
    }
}
