<?php

namespace App\Http\Controllers;

use App\Actions\CheckInGuest;
use App\Actions\SendVerificationCode;
use App\Models\Guest;
use App\Models\User;
use App\RsvpStatus;
use App\Support\DoorStaffSession;
use App\Support\OneTimeCode;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class DoorController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $staff = $this->staff($token);
        $event = $staff->event;

        if (! DoorStaffSession::isVerified($request, $token)) {
            return view('doors.verify', [
                'staff' => $staff,
                'event' => $event,
                'maskedPhone' => DoorStaffSession::maskedPhone($staff),
                'hasPhone' => DoorStaffSession::otpSubject($staff) !== null,
                'minutes' => SystemSettings::codeLifetimeMinutes(),
            ]);
        }

        $event->loadCount([
            'guests as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
            'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
            'guests as guests_count',
        ]);

        return view('doors.show', [
            'staff' => $staff,
            'event' => $event,
            'recentCheckIns' => $event->guests()
                ->whereNotNull('checked_in_at')
                ->latest('checked_in_at')
                ->get(['name', 'serial', 'party_size', 'table_name', 'checked_in_at']),
        ]);
    }

    public function sendCode(Request $request, string $token, SendVerificationCode $sendVerificationCode): RedirectResponse
    {
        $staff = $this->staff($token);
        $subject = DoorStaffSession::otpSubject($staff);

        if ($subject === null) {
            return redirect()
                ->route('doors.show', $token)
                ->withErrors(['code' => __('This door link has no phone number. Ask the host to add one, then send a new link.')]);
        }

        $throttleKey = 'door-otp:'.$subject;

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            return redirect()
                ->route('doors.show', $token)
                ->withErrors(['code' => __('Please wait :seconds seconds before asking for another code.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ])]);
        }

        if (! $sendVerificationCode->handle(SendVerificationCode::DoorStaff, $subject, $staff->name)) {
            return redirect()
                ->route('doors.show', $token)
                ->withErrors(['code' => __('We could not send the SMS code to this number. Check the number and try again.')]);
        }

        RateLimiter::hit($throttleKey, 60);

        return redirect()
            ->route('doors.show', $token)
            ->with('status', __('A code was sent by SMS. Enter it to open the door screen.'));
    }

    public function verifyCode(Request $request, string $token, OneTimeCode $oneTimeCode): RedirectResponse
    {
        $staff = $this->staff($token);
        $subject = DoorStaffSession::otpSubject($staff);

        if ($subject === null) {
            return redirect()
                ->route('doors.show', $token)
                ->withErrors(['code' => __('This door link has no phone number. Ask the host to add one, then send a new link.')]);
        }

        $code = $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ])['code'];

        $normalized = preg_replace('/\D+/', '', $code) ?? '';

        if (! $oneTimeCode->verify(SendVerificationCode::DoorStaff, $subject, $normalized)) {
            return redirect()
                ->route('doors.show', $token)
                ->withErrors(['code' => __('That code is wrong or has expired. Check the SMS or ask for a new code.')]);
        }

        DoorStaffSession::markVerified($request, $token);

        return redirect()
            ->route('doors.show', $token)
            ->with('status', __('Phone verified. You can check guests in now.'));
    }

    public function store(Request $request, string $token, CheckInGuest $checkInGuest): RedirectResponse
    {
        $staff = $this->staff($token);

        if (! DoorStaffSession::isVerified($request, $token)) {
            return redirect()
                ->route('doors.show', $token)
                ->withErrors(['code' => __('Verify your phone with the SMS code before checking guests in.')]);
        }

        $event = $staff->event;
        $code = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ])['code'];
        $guest = $event->guestMatchingCode($code);

        if (! $guest instanceof Guest) {
            return redirect()
                ->route('doors.show', $token)
                ->with('door_message', __('No invitation matches that code.'))
                ->with('check_in', 'denied');
        }

        if (! $guest->cardIsIssued()) {
            return redirect()
                ->route('doors.show', $token)
                ->with('door_message', __('This guest’s invitation card is not ready yet.'))
                ->with('check_in', 'denied');
        }

        $result = $checkInGuest->handle($guest);
        $guest = $result['guest'];

        if (! $result['checkedIn']) {
            return redirect()
                ->route('doors.show', $token)
                ->with('door_message', __(':name already used this card at :time.', [
                    'name' => $guest->name,
                    'time' => $guest->checked_in_at->timezone($event->scheduleTimezone())->translatedFormat('g:i A'),
                ]))
                ->with('check_in', 'denied');
        }

        return redirect()
            ->route('doors.show', $token)
            ->with('door_message', __(':name is checked in. Card :serial cannot be used again.', [
                'name' => $guest->name,
                'serial' => $guest->serial,
            ]))
            ->with('check_in', 'verified')
            ->with('door_guest', $guest->only(['name', 'serial', 'party_size', 'table_name']));
    }

    private function staff(string $token): Guest
    {
        $staff = Guest::query()->where('door_token', $token)->with('event.user')->firstOrFail();
        $owner = $staff->event->user;

        abort_unless($owner instanceof User && ! $owner->isLead(), 404);
        abort_unless(
            $staff->committees()
                ->where('committees.event_id', $staff->event_id)
                ->where('is_door', true)
                ->exists(),
            404,
        );

        return $staff;
    }
}
