{{-- Budget module. --}}
@php
    $control = $control ?? 'form-select';
    $editBudgetId = (string) (request('edit') ?: session('budget_edit', ''));
    $editBudget = $editBudgetId !== ''
        ? $event->budgetItems->firstWhere(fn ($item) => (string) $item->public_id === $editBudgetId)
        : null;
    $openBudgetAdd = request('modal') === 'add' && $editBudget === null;
    $openBudgetEdit = $editBudget !== null;
@endphp
@if ($event->moduleEnabled('budget'))
<section id="budget" class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title mb-0">{{ __('Budget') }}</h2>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#budget-add-modal">
            <i class="fi fi-rr-plus me-1" aria-hidden="true"></i>{{ __('Add budget line') }}
        </button>
    </div>
    <div class="card-body">
        @if (session('budget_notice'))
            <div class="alert alert-success" role="status" data-budget-notice data-emca-dismiss>{{ session('budget_notice') }}</div>
        @endif
        <p class="text-body">{{ __('Income TZS :income. Expenses TZS :expense.', ['income' => number_format($income), 'expense' => number_format($expense)]) }}</p>
        <p class="text-body">{{ __('Owned by the main committee. Assign a line to a sub-committee when that team manages the spend.') }}</p>

        <div class="row g-3 align-items-start emca-data-panel" data-simplebar>
            @forelse ($event->budgetItems as $item)
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span>
                                    <span class="fw-semibold">{{ $item->label }}</span>
                                    <span class="text-body">{{ $item->kind->label() }}{{ $item->sector ? ' · '.$item->sector : '' }}{{ $item->committee ? ' · '.$item->committee->name : '' }}, TZS {{ number_format($item->amount) }}</span>
                                </span>
                                <div class="d-flex align-items-center gap-2">
                                    <a class="btn btn-sm btn-light" href="{{ route('events.budget.index', ['event' => $event, 'edit' => $item->getRouteKey()]) }}">
                                        <i class="fi fi-rr-edit me-1" aria-hidden="true"></i>{{ __('Edit') }}
                                    </a>
                                    <form method="POST" action="{{ route('events.budget-items.destroy', [$event, $item]) }}" data-emca-confirm="{{ __('Remove this budget line?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fi fi-rr-trash me-1" aria-hidden="true"></i>{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card"><div class="card-body text-body">{{ __('No budget lines yet.') }}</div></div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<div class="modal fade" id="budget-add-modal" tabindex="-1" aria-labelledby="budget-add-modal-label" aria-hidden="true" @if ($openBudgetAdd) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="budget-add-modal-label">{{ __('Add budget line') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('events.budget-items.store', $event) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <x-field name="kind" label="{{ __('Kind') }}">
                                <select id="budget-add-kind" name="kind" class="{{ $control }}" required>
                                    @foreach (\App\BudgetKind::cases() as $kind)
                                        <option value="{{ $kind->value }}" @selected(old('kind') === $kind->value)>{{ $kind->label() }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-4">
                            <x-field name="label" label="{{ __('Label') }}">
                                <x-input id="budget-add-label" name="label" value="{{ old('label') }}" required />
                            </x-field>
                        </div>
                        <div class="col-md-4">
                            <x-field name="amount" label="{{ __('Amount (TZS)') }}">
                                <x-input id="budget-add-amount" name="amount" type="text" inputmode="numeric" autocomplete="off" data-emca-money value="{{ old('amount') }}" required />
                            </x-field>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <x-field name="committee_id" label="{{ __('Committee') }}">
                                <select id="budget-add-committee_id" name="committee_id" class="form-select">
                                    <option value="">{{ __('Main committee / event-wide') }}</option>
                                    @foreach ($event->committees->sortBy(fn ($c) => [$c->parent_id ? 1 : 0, $c->name]) as $committee)
                                        <option value="{{ $committee->id }}" @selected((string) old('committee_id') === (string) $committee->id)>
                                            {{ $committee->name }}{{ $committee->isRoot() ? ' · '.__('Main') : ' · '.__('Sub') }}
                                        </option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-4">
                            <x-field name="sector" label="{{ __('Budget sector') }}">
                                <x-input id="budget-add-sector" name="sector" value="{{ old('sector') }}" placeholder="{{ __('For example: Catering') }}" />
                            </x-field>
                        </div>
                        <div class="col-md-4">
                            <x-field name="notes" label="{{ __('Notes') }}">
                                <x-input id="budget-add-notes" name="notes" value="{{ old('notes') }}" />
                            </x-field>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <x-button>{{ __('Add budget line') }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($editBudget)
    @php $budgetBag = 'budget-'.$editBudget->id; @endphp
    <div class="modal fade" id="budget-edit-modal" tabindex="-1" aria-labelledby="budget-edit-modal-label" aria-hidden="true" @if ($openBudgetEdit) data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="budget-edit-modal-label">{{ __('Edit budget line') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('events.budget-items.update', [$event, $editBudget]) }}">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-12">
                                <x-field name="kind" :for="'budget-edit-kind'" :bag="$budgetBag" label="{{ __('Kind') }}">
                                    <select id="budget-edit-kind" name="kind" class="{{ $control }}" required>
                                        @foreach (\App\BudgetKind::cases() as $kind)
                                            <option value="{{ $kind->value }}" @selected(old('kind', $editBudget->kind->value) === $kind->value)>{{ $kind->label() }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-12">
                                <x-field name="label" :for="'budget-edit-label'" :bag="$budgetBag" label="{{ __('Label') }}">
                                    <x-input id="budget-edit-label" name="label" :value="old('label', $editBudget->label)" :bag="$budgetBag" required />
                                </x-field>
                            </div>
                            <div class="col-12">
                                <x-field name="amount" :for="'budget-edit-amount'" :bag="$budgetBag" label="{{ __('Amount (TZS)') }}">
                                    <x-input id="budget-edit-amount" name="amount" type="text" inputmode="numeric" autocomplete="off" data-emca-money :value="old('amount', $editBudget->amount)" :bag="$budgetBag" required />
                                </x-field>
                            </div>
                            <div class="col-12">
                                <x-field name="committee_id" :for="'budget-edit-committee'" :bag="$budgetBag" label="{{ __('Committee') }}">
                                    <select id="budget-edit-committee" name="committee_id" class="form-select">
                                        <option value="">{{ __('Main committee / event-wide') }}</option>
                                        @foreach ($event->committees->sortBy(fn ($c) => [$c->parent_id ? 1 : 0, $c->name]) as $committee)
                                            <option value="{{ $committee->id }}" @selected((string) old('committee_id', $editBudget->committee_id) === (string) $committee->id)>
                                                {{ $committee->name }}{{ $committee->isRoot() ? ' · '.__('Main') : ' · '.__('Sub') }}
                                            </option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-12">
                                <x-field name="sector" :for="'budget-edit-sector'" :bag="$budgetBag" label="{{ __('Budget sector') }}">
                                    <x-input id="budget-edit-sector" name="sector" :value="old('sector', $editBudget->sector)" :bag="$budgetBag" placeholder="{{ __('For example: Catering') }}" />
                                </x-field>
                            </div>
                            <div class="col-12">
                                <x-field name="notes" :for="'budget-edit-notes'" :bag="$budgetBag" label="{{ __('Notes') }}">
                                    <x-input id="budget-edit-notes" name="notes" :value="old('notes', $editBudget->notes)" :bag="$budgetBag" />
                                </x-field>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <button class="btn btn-primary" type="submit"><i class="fi fi-rr-disk me-1" aria-hidden="true"></i>{{ __('Save budget line') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
@endif
