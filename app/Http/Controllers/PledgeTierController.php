<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StorePledgeTierRequest;
use App\Models\Event;
use App\Models\PledgeTier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PledgeTierController extends Controller
{
    use ManagesOwnedEvent;

    public function store(StorePledgeTierRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'pledges');

        $data = $request->validated();
        $maxSort = (int) $event->pledgeTiers()->max('sort_order');

        $event->pledgeTiers()->create([
            'label' => $data['label'],
            'amount' => $data['amount'],
            'sort_order' => $data['sort_order'] ?? ($maxSort + 1),
        ]);

        return to_route('events.pledges.index', $event)
            ->with('pledge_notice', __('Contribution tier saved.'));
    }

    public function destroy(Request $request, Event $event, PledgeTier $pledgeTier): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'pledges');

        abort_unless((int) $pledgeTier->event_id === (int) $event->id, 404);

        $pledgeTier->delete();

        return to_route('events.pledges.index', $event)
            ->with('pledge_notice', __('Contribution tier removed.'));
    }
}
