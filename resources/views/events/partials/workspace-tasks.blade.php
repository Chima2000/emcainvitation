{{-- Tasks module. --}}
@php
    $control = $control ?? 'form-select';
    $taskDueMin = now()->timezone(config('app.timezone'))->toDateString();
    $editTaskId = (string) (request('edit') ?: session('task_edit', ''));
    $editTask = $editTaskId !== ''
        ? $event->tasks->firstWhere(fn ($task) => (string) $task->public_id === $editTaskId)
        : null;
    $openTaskAdd = request('modal') === 'add' && $editTask === null;
    $openTaskEdit = $editTask !== null;
@endphp
@if ($event->moduleEnabled('tasks'))
<section id="tasks" class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title mb-0">{{ __('Tasks') }}</h2>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#task-add-modal">
            <i class="fi fi-rr-plus me-1" aria-hidden="true"></i>{{ __('Add task') }}
        </button>
    </div>
    <div class="card-body">
        @if (session('task_notice'))
            <div class="alert alert-success" role="status" data-task-notice data-emca-dismiss>{{ session('task_notice') }}</div>
        @endif

        <div class="row g-3 align-items-start emca-data-panel" data-simplebar>
            @forelse ($event->tasks as $task)
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span>
                                    <span class="fw-semibold">{{ $task->title }}</span>
                                    <span class="text-body">{{ $task->due_on?->translatedFormat('j M Y') }} {{ $task->notes }}</span>
                                </span>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <a class="btn btn-sm btn-light" href="{{ route('events.tasks.index', ['event' => $event, 'edit' => $task->getRouteKey()]) }}">
                                        <i class="fi fi-rr-edit me-1" aria-hidden="true"></i>{{ __('Edit') }}
                                    </a>
                                    <form method="POST" action="{{ route('events.tasks.update', [$event, $task]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $task->status === \App\TaskStatus::Done ? \App\TaskStatus::Open->value : \App\TaskStatus::Done->value }}">
                                        <x-button variant="secondary">{{ $task->status === \App\TaskStatus::Done ? __('Mark open') : __('Mark done') }}</x-button>
                                    </form>
                                    <form method="POST" action="{{ route('events.tasks.destroy', [$event, $task]) }}" data-emca-confirm="{{ __('Remove this task?') }}">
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
                    <div class="card"><div class="card-body text-body">{{ __('No tasks yet.') }}</div></div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<div class="modal fade" id="task-add-modal" tabindex="-1" aria-labelledby="task-add-modal-label" aria-hidden="true" @if ($openTaskAdd) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="task-add-modal-label">{{ __('Add task') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('events.tasks.store', $event) }}">
                    @csrf
                    <x-field name="title" label="{{ __('Task') }}">
                        <x-input id="task-add-title" name="title" value="{{ old('title') }}" required />
                    </x-field>
                    <x-field name="due_on" label="{{ __('Due') }}">
                        <x-input id="task-add-due_on" name="due_on" type="date" min="{{ $taskDueMin }}" value="{{ old('due_on') }}" />
                    </x-field>
                    <x-field name="notes" label="{{ __('Notes') }}">
                        <x-input id="task-add-notes" name="notes" value="{{ old('notes') }}" />
                    </x-field>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <x-button>{{ __('Add task') }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($editTask)
    @php $taskBag = 'task-'.$editTask->id; @endphp
    <div class="modal fade" id="task-edit-modal" tabindex="-1" aria-labelledby="task-edit-modal-label" aria-hidden="true" @if ($openTaskEdit) data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="task-edit-modal-label">{{ __('Edit task') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('events.tasks.update', [$event, $editTask]) }}">
                        @csrf
                        @method('PATCH')
                        <x-field name="title" :for="'task-edit-title'" :bag="$taskBag" label="{{ __('Task') }}">
                            <x-input id="task-edit-title" name="title" :value="old('title', $editTask->title)" :bag="$taskBag" required />
                        </x-field>
                        <x-field name="due_on" :for="'task-edit-due_on'" :bag="$taskBag" label="{{ __('Due') }}">
                            <x-input id="task-edit-due_on" name="due_on" type="date" min="{{ $taskDueMin }}" :value="old('due_on', $editTask->due_on?->toDateString())" :bag="$taskBag" />
                        </x-field>
                        <x-field name="notes" :for="'task-edit-notes'" :bag="$taskBag" label="{{ __('Notes') }}">
                            <x-input id="task-edit-notes" name="notes" :value="old('notes', $editTask->notes)" :bag="$taskBag" />
                        </x-field>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <button class="btn btn-primary" type="submit"><i class="fi fi-rr-disk me-1" aria-hidden="true"></i>{{ __('Save task') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
@endif
