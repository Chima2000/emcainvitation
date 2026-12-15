<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\EventStatus;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\UpdateEventSettingsRequest;
use App\Models\Event;
use App\Support\EventScheduleChangeNotice;
use App\Support\EventStatusTransition;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventSettingsController extends Controller
{
    use ManagesOwnedEvent;

    public function show(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);

        $event->loadMissing('package');

        $tz = $event->scheduleTimezone();
        $statusBits = $event->status->label();

        if ($event->isOngoing()) {
            $statusBits .= ' · '.__('Ongoing');
        }

        if ($event->isCompletedDerived()) {
            $statusBits .= ' · '.__('Completed');
        }

        return view('events.settings', [
            'event' => $event,
            'tz' => $tz,
            'statusBits' => $statusBits,
        ]);
    }

    public function update(UpdateEventSettingsRequest $request, Event $event): RedirectResponse
    {
        $event->fill($request->safe()->only([
            'timezone',
            'rsvp_deadline',
            'allow_plus_ones',
            'max_plus_ones',
            'max_attendance',
            'meal_preferences_enabled',
            'is_public',
        ]));
        $event->save();

        return redirect()
            ->route('events.settings', $event)
            ->with('status', __('Settings saved.'));
    }

    public function updateStatus(
        Request $request,
        Event $event,
        EventStatusTransition $transitions,
        RecordActivity $recordActivity,
    ): RedirectResponse {
        $this->ownedEvent($request, $event);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(EventStatus::class)],
        ]);

        $to = EventStatus::from($validated['status']);

        abort_unless(in_array($to, [EventStatus::Cancelled, EventStatus::Archived, EventStatus::Draft], true), 422);

        $transitions->apply($event, $to);
        $event->save();

        $action = match ($to) {
            EventStatus::Cancelled => 'event.cancelled',
            EventStatus::Archived => 'event.archived',
            default => 'event.updated',
        };
        $recordActivity->handle($request->user(), $action, $event, [
            'status' => $to->value,
        ], $event);

        return redirect()
            ->route('events.settings', $event)
            ->with('status', __('Event marked as :status.', ['status' => $to->label()]));
    }

    public function dismissScheduleNotice(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);

        EventScheduleChangeNotice::clear($event);

        return redirect()
            ->route('events.show', $event)
            ->with('status', __('Schedule notice dismissed. Remind guests yourself if they need the new details.'));
    }
}
