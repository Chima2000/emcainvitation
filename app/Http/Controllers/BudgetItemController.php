<?php

namespace App\Http\Controllers;

use App\BudgetKind;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StoreBudgetItemRequest;
use App\Http\Requests\UpdateBudgetItemRequest;
use App\Models\BudgetItem;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BudgetItemController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'budget');

        $event->load([
            'budgetItems' => fn ($query) => $query->with('committee')->latest(),
            'committees',
        ]);

        return view('events.budget', [
            'event' => $event,
            'income' => (int) $event->budgetItems->where('kind', BudgetKind::Income)->sum('amount'),
            'expense' => (int) $event->budgetItems->where('kind', BudgetKind::Expense)->sum('amount'),
        ]);
    }

    public function store(StoreBudgetItemRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'budget');
        $event->budgetItems()->create($request->validated());

        return $this->budgetBack($event, __('Budget line saved.'));
    }

    public function update(UpdateBudgetItemRequest $request, Event $event, BudgetItem $budgetItem): RedirectResponse
    {
        $this->requireEventModule($event, 'budget');
        $this->ownedChild($event, $budgetItem);

        $budgetItem->update($request->validated());

        return $this->budgetBack($event, __('Budget line updated.'));
    }

    public function destroy(Request $request, Event $event, BudgetItem $budgetItem): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $budgetItem);

        $budgetItem->delete();

        return $this->budgetBack($event, __('Budget line removed.'));
    }

    private function budgetBack(Event $event, string $message): RedirectResponse
    {
        return to_route('events.budget.index', $event)
            ->with('budget_notice', $message);
    }
}
