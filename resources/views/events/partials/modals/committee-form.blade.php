@php
    $control = $control ?? 'form-select';
    $kind = $kind ?? 'main';
    $open = $open ?? false;
    $showDoor = $showDoor ?? false;
    $parentId = $parentId ?? null;
    $defaultName = $defaultName ?? '';
    $doorCommittee = $doorCommittee ?? null;
@endphp
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $modalId }}-label">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if ($committeeGuests->isEmpty())
                    <p class="text-body mb-0">{{ __('Add people to the event guest list before creating a committee.') }}</p>
                @else
                    <form method="POST" action="{{ route('events.committees.store', $event) }}">
                        @csrf
                        <input type="hidden" name="kind" value="{{ $kind }}">
                        @if ($parentId)
                            <input type="hidden" name="parent_id" value="{{ $parentId }}">
                        @endif
                        <x-field name="name" label="{{ __('Committee name') }}">
                            <x-input id="{{ $modalId }}-name" name="name" value="{{ old('name', $defaultName) }}" maxlength="120" required />
                        </x-field>
                        <label class="form-label">{{ __('Committee and participants') }}</label>
                        @include('events.partials.committee-people', [
                            'guests' => $committeeGuests,
                            'prefix' => $modalId,
                            'selectedParticipants' => old('participant_ids', []),
                            'selectedLeader' => old('leader_guest_id'),
                        ])
                        @error('leader_guest_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        @error('participant_ids')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <x-field name="secretary_guest_id" label="{{ \App\CommitteeRole::Secretary->label() }}">
                                    <select id="{{ $modalId }}-secretary" name="secretary_guest_id" class="{{ $control }}">
                                        <option value="">{{ __('None') }}</option>
                                        @foreach ($committeeGuests as $guest)
                                            <option value="{{ $guest->id }}" @selected((string) old('secretary_guest_id') === (string) $guest->id)>{{ $guest->name }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="treasurer_guest_id" label="{{ \App\CommitteeRole::Treasurer->label() }}">
                                    <select id="{{ $modalId }}-treasurer" name="treasurer_guest_id" class="{{ $control }}">
                                        <option value="">{{ __('None') }}</option>
                                        @foreach ($committeeGuests as $guest)
                                            <option value="{{ $guest->id }}" @selected((string) old('treasurer_guest_id') === (string) $guest->id)>{{ $guest->name }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                        </div>
                        @if ($kind === 'sub')
                            @if ($doorCommittee)
                                <p class="text-body mt-3">{{ __('Door committee: :name. Only that committee can hold door links.', ['name' => $doorCommittee->name]) }}</p>
                            @elseif ($showDoor)
                                <div class="border rounded-3 p-3 mt-3 mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" name="is_door" id="{{ $modalId }}-is_door" value="1" @checked(old('is_door'))>
                                        <label class="form-check-label" for="{{ $modalId }}-is_door">{{ __('This sub-committee works the door') }}</label>
                                    </div>
                                    <p class="form-text">{{ __('Only one door sub-committee per event. Chosen members get their own door link.') }}</p>
                                    <p class="form-label mb-1">{{ __('Door link holders') }}</p>
                                    @foreach ($committeeGuests as $guest)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="door_guest_ids[]" id="{{ $modalId }}-door-{{ $guest->id }}" value="{{ $guest->id }}" @checked(in_array((string) $guest->id, array_map('strval', old('door_guest_ids', [])), true))>
                                            <label class="form-check-label" for="{{ $modalId }}-door-{{ $guest->id }}">{{ $guest->name }}</label>
                                        </div>
                                    @endforeach
                                    @error('door_guest_ids')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif
                        @endif
                        <div class="d-flex justify-content-end gap-2 mt-3">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <button class="btn btn-primary" type="submit">{{ $kind === 'main' ? __('Create main committee') : __('Create sub-committee') }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
