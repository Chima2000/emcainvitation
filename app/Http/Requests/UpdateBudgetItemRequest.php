<?php

namespace App\Http\Requests;

use App\Models\BudgetItem;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;

class UpdateBudgetItemRequest extends StoreBudgetItemRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $item = $this->route('budgetItem');

        if ($item instanceof BudgetItem) {
            $this->errorBag = 'budget-'.$item->getKey();
        }
    }

    protected function failedValidation(Validator $validator): void
    {
        $item = $this->route('budgetItem');

        if ($item instanceof BudgetItem) {
            session()->flash('budget_edit', $item->getRouteKey());

            throw (new ValidationException($validator))
                ->errorBag($this->errorBag)
                ->redirectTo(route('events.budget.index', [
                    'event' => $this->route('event'),
                    'edit' => $item->getRouteKey(),
                ]));
        }

        parent::failedValidation($validator);
    }
}
