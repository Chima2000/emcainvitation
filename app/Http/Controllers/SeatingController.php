<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Controllers\Concerns\ReturnsToGuestsModal;
use App\Http\Requests\AssignGuestSeatRequest;
use App\Http\Requests\RenameEventTableRequest;
use App\Models\Event;
use App\Models\Guest;
use App\Support\EventSeatingBoard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeatingController extends Controller
{
    use ManagesOwnedEvent;
    use ReturnsToGuestsModal;

    public function index(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'seating');

        return $this->redirectGuestsModal($event, 'seating');
    }

    public function assign(AssignGuestSeatRequest $request, Event $event, Guest $guest): RedirectResponse
    {
        $this->requireEventModule($event, 'seating');
        $this->ownedChild($event, $guest);

        $table = $request->validated('table_name');

        $guest->forceFill([
            'table_name' => filled($table) ? $table : null,
        ])->save();

        return $this->backToGuestsModal(
            $event,
            'seating',
            'seating_notice',
            filled($table)
                ? __('Guest placed at :table.', ['table' => $table])
                : __('Guest removed from the table list.'),
        );
    }

    public function rename(RenameEventTableRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'seating');

        $from = $request->validated('from');
        $to = $request->validated('to');

        if ($from === $to) {
            return $this->redirectGuestsModal($event, 'seating');
        }

        DB::transaction(function () use ($event, $from, $to): void {
            $event->guests()
                ->where('table_name', $from)
                ->update(['table_name' => $to]);
        });

        return $this->backToGuestsModal(
            $event,
            'seating',
            'seating_notice',
            __('Table renamed to :table.', ['table' => $to]),
        );
    }

    public function print(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'seating');

        $board = EventSeatingBoard::for($event);
        $tables = $board['tables']->filter(fn (array $table): bool => $table['guests']->isNotEmpty())->values();

        return view('events.seating-print', [
            'event' => $event,
            'tables' => $tables,
        ]);
    }
}
