@php
    $control = $control ?? 'form-select';
    $committeeMemberIds = $editCommittee->guests->pluck('id')->all();
    $guestsToAdd = $committeeGuests->whereNotIn('id', $committeeMemberIds);
    $secretaryId = $editCommittee->guestWithRole(\App\CommitteeRole::Secretary)?->id;
    $treasurerId = $editCommittee->guestWithRole(\App\CommitteeRole::Treasurer)?->id;
    $chairId = $editCommittee->guestWithRole(\App\CommitteeRole::Chair)?->id ?? $editCommittee->leader_guest_id;
@endphp
<div class="modal fade" id="committee-edit-modal" tabindex="-1" aria-labelledby="committee-edit-modal-label" aria-hidden="true" data-emca-open="1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="committee-edit-modal-label">{{ __('Edit committee') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('events.committees.update', [$event, $editCommittee]) }}" class="mb-4">
                    @csrf
                    @method('PUT')
                    <x-field name="name" label="{{ __('Committee name') }}">
                        <x-input id="committee-edit-name" name="name" class="emca-fit-name" value="{{ old('name', $editCommittee->name) }}" maxlength="120" required />
                    </x-field>
                    <label class="form-label">{{ __('Committee and participants') }}</label>
                    @include('events.partials.committee-people', [
                        'guests' => $committeeGuests,
                        'prefix' => 'edit-committee-'.$editCommittee->id,
                        'selectedParticipants' => old('participant_ids', $committeeMemberIds),
                        'selectedLeader' => old('leader_guest_id', $chairId),
                    ])
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <x-field name="secretary_guest_id" label="{{ \App\CommitteeRole::Secretary->label() }}">
                                <select id="committee-edit-secretary" name="secretary_guest_id" class="{{ $control }}">
                                    <option value="">{{ __('None') }}</option>
                                    @foreach ($committeeGuests as $guest)
                                        <option value="{{ $guest->id }}" @selected((string) old('secretary_guest_id', $secretaryId) === (string) $guest->id)>{{ $guest->name }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="treasurer_guest_id" label="{{ \App\CommitteeRole::Treasurer->label() }}">
                                <select id="committee-edit-treasurer" name="treasurer_guest_id" class="{{ $control }}">
                                    <option value="">{{ __('None') }}</option>
                                    @foreach ($committeeGuests as $guest)
                                        <option value="{{ $guest->id }}" @selected((string) old('treasurer_guest_id', $treasurerId) === (string) $guest->id)>{{ $guest->name }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                    </div>
                    @if (! $editCommittee->isRoot())
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_door" id="committee-edit-is_door" value="1" @checked(old('is_door', $editCommittee->is_door))>
                            <label class="form-check-label" for="committee-edit-is_door">{{ __('This sub-committee works the door') }}</label>
                        </div>
                    @endif
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <button class="btn btn-primary" type="submit">{{ __('Save committee') }}</button>
                    </div>
                </form>

                @if ($guestsToAdd->isNotEmpty())
                    <h3 class="h6">{{ __('Add guests') }}</h3>
                    <form method="POST" action="{{ route('events.committees.guests.store', [$event, $editCommittee]) }}">
                        @csrf
                        <input type="hidden" name="committee_form" value="{{ $editCommittee->id }}">
                        @include('events.partials.committee-people', [
                            'guests' => $guestsToAdd,
                            'prefix' => 'add-committee-'.$editCommittee->id,
                            'chooseLeader' => false,
                            'participantField' => 'guest_ids',
                            'selectedParticipants' => (string) old('committee_form') === (string) $editCommittee->id ? old('guest_ids', []) : [],
                        ])
                        <button class="btn btn-sm btn-primary mt-2" type="submit">{{ __('Add guests') }}</button>
                    </form>
                @else
                    <p class="text-body mb-0">{{ __('Every guest on this event is already on this committee.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
