<?php

namespace App\Http\Controllers;

use App\EventStatus;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Models\Event;
use App\Support\EventStatusTransition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventSettingsController extends Controller
{
    use ManagesOwnedEvent;

    public function updateStatus(Request $request, Event $event, EventStatusTransition $transitions): RedirectResponse
    {
        $this->ownedEvent($request, $event);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(EventStatus::class)],
        ]);

        $to = EventStatus::from($validated['status']);

        abort_unless(in_array($to, [EventStatus::Cancelled, EventStatus::Archived, EventStatus::Draft], true), 422);

        $transitions->apply($event, $to);
        $event->save();

        return redirect()
            ->route('events.show', $event)
            ->with('status', __('Event marked as :status.', ['status' => $to->label()]));
    }
}
