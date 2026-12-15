<?php

namespace App\Http\Controllers;

use App\Actions\CheckInGuest;
use App\Actions\RecordActivity;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StoreCheckInRequest;
use App\Models\Event;
use App\Models\Guest;
use App\RsvpStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'check_in');

        $event->loadCount([
            'guests as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
            'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
            'guests as guests_count',
        ]);

        $doorCommittee = $event->committees()
            ->where('is_door', true)
            ->with(['guests' => fn ($query) => $query->orderBy('name')->select(['guests.id', 'guests.name', 'guests.phone', 'guests.door_token'])])
            ->first();

        $openDoorModal = $request->string('modal')->toString() === 'crew' ? 'crew' : null;

        return view('events.door', [
            'event' => $event,
            'doorCommittee' => $doorCommittee,
            'openDoorModal' => $openDoorModal,
            'recentCheckIns' => $event->guests()
                ->whereNotNull('checked_in_at')
                ->latest('checked_in_at')
                ->get(['name', 'serial', 'party_size', 'table_name', 'checked_in_at']),
        ]);
    }

    public function store(StoreCheckInRequest $request, Event $event, CheckInGuest $checkInGuest): RedirectResponse
    {
        abort_unless($request->user()?->can('checkIn', $event) ?? false, 404);
        $this->requireEventModule($event, 'check_in');
        abort_unless($event->entitlements()->canUseCheckIn(), 404);

        $guest = $event->guestMatchingCode($request->string('code')->toString());

        if (! $guest instanceof Guest) {
            return redirect()
                ->route('events.door', $event)
                ->with('door_message', __('No invitation matches that code.'))
                ->with('check_in', 'denied');
        }

        return $this->finish($event, $guest, $checkInGuest);
    }

    public function scan(Request $request, string $token, CheckInGuest $checkInGuest): View|RedirectResponse
    {
        $guest = Guest::query()->where('token', $token)->firstOrFail();
        $event = $guest->event;

        abort_unless($request->user()?->can('update', $event) ?? false, 404);

        $result = $checkInGuest->handle($guest);
        $guest = $result['guest'];

        return view('check-ins.result', [
            'event' => $event,
            'guest' => $guest,
            'checkedIn' => $result['checkedIn'],
            'doorMessage' => $result['checkedIn']
                ? __(':name is checked in. Card :serial cannot be used again.', [
                    'name' => $guest->name,
                    'serial' => $guest->serial,
                ])
                : __(':name already used this card at :time.', [
                    'name' => $guest->name,
                    'time' => $guest->checked_in_at->timezone($event->scheduleTimezone())->translatedFormat('g:i A'),
                ]),
        ]);
    }

    private function finish(Event $event, Guest $guest, CheckInGuest $checkInGuest): RedirectResponse
    {
        $result = $checkInGuest->handle($guest);

        if (! $result['checkedIn']) {
            return redirect()
                ->route('events.door', $event)
                ->with('door_message', __(':name already used this card at :time.', [
                    'name' => $guest->name,
                    'time' => $guest->checked_in_at->timezone($event->scheduleTimezone())->translatedFormat('g:i A'),
                ]))
                ->with('check_in', 'denied');
        }

        $user = request()->user();
        if ($user !== null) {
            app(RecordActivity::class)->handle($user, 'guest.checked_in', $event, [
                'guest_id' => $guest->id,
            ], $guest);
        }

        return redirect()
            ->route('events.door', $event)
            ->with('door_message', __(':name is checked in. Card :serial cannot be used again.', [
                'name' => $guest->name,
                'serial' => $guest->serial,
            ]))
            ->with('check_in', 'verified')
            ->with('door_guest', $guest->only(['name', 'serial', 'party_size', 'table_name']));
    }
}
