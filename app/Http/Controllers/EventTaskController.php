<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StoreEventTaskRequest;
use App\Http\Requests\UpdateEventTaskRequest;
use App\Models\Event;
use App\Models\EventTask;
use App\TaskStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventTaskController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'tasks');

        $event->load(['tasks' => fn ($query) => $query->orderBy('due_on')]);

        return view('events.tasks', [
            'event' => $event,
        ]);
    }

    public function store(StoreEventTaskRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'tasks');
        $event->tasks()->create([
            ...$request->safe()->except(['status']),
            'status' => $request->enum('status', TaskStatus::class) ?? TaskStatus::Open,
        ]);

        return $this->taskBack($event, __('Task added.'));
    }

    public function update(UpdateEventTaskRequest $request, Event $event, EventTask $task): RedirectResponse
    {
        $this->ownedChild($event, $task);

        $task->update($request->validated());

        return $this->taskBack($event, __('Task updated.'));
    }

    public function destroy(Request $request, Event $event, EventTask $task): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $task);

        $task->delete();

        return $this->taskBack($event, __('Task removed.'));
    }

    private function taskBack(Event $event, string $message): RedirectResponse
    {
        return to_route('events.tasks.index', $event)
            ->with('task_notice', $message);
    }
}
