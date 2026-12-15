@php
    $control = $control ?? 'form-select';
    $editMeeting = $editMeeting ?? null;
    $open = $open ?? false;
    $isEdit = $editMeeting !== null;
    $action = $isEdit
        ? route('events.committee-meetings.update', [$event, $editMeeting])
        : route('events.committee-meetings.store', $event);
    $committeeChoices = collect([$mainCommittee])->merge($subCommittees)->filter();
    $attendancePool = $committeeChoices
        ->flatMap(fn ($committee) => $committee->guests)
        ->unique('id')
        ->sortBy('name')
        ->values();
@endphp

<div class="modal fade" id="committee-meeting-modal" tabindex="-1" aria-labelledby="committee-meeting-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="committee-meeting-modal-label">{{ $isEdit ? __('Edit meeting') : __('Record meeting') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ $action }}">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif
                    <x-field name="committee_id" label="{{ __('Committee') }}">
                        <select id="meeting-committee_id" name="committee_id" class="{{ $control }}" required>
                            @foreach ($committeeChoices as $choice)
                                <option value="{{ $choice->id }}" @selected((string) old('committee_id', $editMeeting?->committee_id ?? $mainCommittee?->id) === (string) $choice->id)>
                                    {{ $choice->name }}{{ $choice->isRoot() ? ' · '.__('Main') : '' }}
                                </option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field name="title" label="{{ __('Title') }}">
                        <x-input id="meeting-title" name="title" value="{{ old('title', $editMeeting?->title) }}" required maxlength="160" />
                    </x-field>
                    <x-field name="held_at" label="{{ __('When') }}">
                        <x-input id="meeting-held_at" name="held_at" type="datetime-local" value="{{ old('held_at', $editMeeting?->held_at?->timezone($event->scheduleTimezone())->format('Y-m-d\\TH:i')) }}" required />
                    </x-field>
                    <x-field name="agenda" label="{{ __('Agenda') }}">
                        <textarea id="meeting-agenda" name="agenda" rows="3" class="form-control">{{ old('agenda', $editMeeting?->agenda) }}</textarea>
                    </x-field>
                    <x-field name="minutes" label="{{ __('Minutes / decisions') }}">
                        <textarea id="meeting-minutes" name="minutes" rows="4" class="form-control">{{ old('minutes', $editMeeting?->minutes) }}</textarea>
                    </x-field>
                    @if ($attendancePool->isNotEmpty())
                        <p class="form-label mb-1">{{ __('Attendance') }}</p>
                        <p class="text-body small">{{ __('Includes main committee officers and every sub-committee member.') }}</p>
                        @foreach ($attendancePool as $guest)
                            @php
                                $current = old('attendance.'.$guest->id, $editMeeting?->attendees->firstWhere('id', $guest->id)?->pivot->attendance ?? \App\MeetingAttendance::Present->value);
                            @endphp
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom py-1">
                                <span>{{ $guest->name }}</span>
                                <select name="attendance[{{ $guest->id }}]" class="{{ $control }}" style="max-width: 10rem;" aria-label="{{ __('Attendance for :name', ['name' => $guest->name]) }}">
                                    @foreach (\App\MeetingAttendance::cases() as $status)
                                        <option value="{{ $status->value }}" @selected($current === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    @endif

                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <button class="btn btn-primary" type="submit">{{ $isEdit ? __('Save meeting') : __('Record meeting') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
