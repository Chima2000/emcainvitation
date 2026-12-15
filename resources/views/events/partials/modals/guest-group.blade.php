@php
    $open = ($openGuestModal ?? null) === 'group';
@endphp
<div class="modal fade" id="guest-group-modal" tabindex="-1" aria-labelledby="guest-group-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-group-modal-label">{{ __('Guest groups') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="text-body">{{ __('A group is a named set of guests already on this event. You can prepare a message for one group.') }}</p>
                @if ($committeeGuests->isNotEmpty())
                    <form method="POST" action="{{ route('events.groups.store', $event) }}" class="mb-3">
                        @csrf
                        <x-field name="name" label="{{ __('Group name') }}">
                            <x-input id="guest-group-name" name="name" value="{{ old('name') }}" maxlength="80" required />
                        </x-field>
                        <div class="mb-3">
                            @foreach ($committeeGuests as $member)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="guest_ids[]" id="modal-group-guest-{{ $member->id }}" value="{{ $member->id }}" @checked(in_array((string) $member->id, array_map('strval', old('guest_ids', [])), true))>
                                    <label class="form-check-label" for="modal-group-guest-{{ $member->id }}">{{ $member->name }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex justify-content-end gap-2 mb-3">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button>{{ __('Save group') }}</x-button>
                        </div>
                    </form>
                @endif
                <ul class="list-unstyled mb-0">
                    @forelse ($guestGroups as $group)
                        <li class="d-flex justify-content-between gap-2 py-1 border-bottom">
                            <span>{{ $group->name }} · {{ trans_choice(':count guest|:count guests', $group->guests->count(), ['count' => $group->guests->count()]) }}</span>
                            <form method="POST" action="{{ route('events.groups.destroy', [$event, $group]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-link btn-sm px-0" type="submit">{{ __('Remove') }}</button>
                            </form>
                        </li>
                    @empty
                        <li class="text-body">{{ __('No groups yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
