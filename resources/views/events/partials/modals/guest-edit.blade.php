@php
    $editGuest = $editGuest ?? null;
    $open = $editGuest !== null;
    $statuses = \App\RsvpStatus::cases();
@endphp
<div class="modal fade" id="guest-edit-modal" tabindex="-1" aria-labelledby="guest-edit-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-edit-modal-label">{{ __('Edit guest') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if ($editGuest)
                    <p class="text-body">{{ __('Card :serial', ['serial' => $editGuest->serial]) }}</p>
                    <form method="POST" action="{{ route('events.guests.update', [$event, $editGuest]) }}">
                        @csrf
                        @method('PUT')
                        <x-field name="name" label="{{ __('Name') }}">
                            <x-input id="guest-edit-name" name="name" value="{{ old('name', $editGuest->name) }}" required />
                        </x-field>
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="phone" label="{{ __('Phone') }}">
                                    <x-input id="guest-edit-phone" name="phone" value="{{ old('phone', $editGuest->phone) }}" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="email" label="{{ __('Email') }}">
                                    <x-input id="guest-edit-email" name="email" type="email" value="{{ old('email', $editGuest->email) }}" />
                                </x-field>
                            </div>
                        </div>
                        <x-field name="gender" label="{{ __('Gender') }}">
                            <select id="guest-edit-gender" name="gender" class="form-select">
                                <option value="">{{ __('Prefer not to say') }}</option>
                                @foreach (\App\GuestGender::cases() as $gender)
                                    <option value="{{ $gender->value }}" @selected(old('gender', $editGuest->gender?->value) === $gender->value)>{{ $gender->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        @include('events.partials.guest-ticket-preset', ['prefix' => 'guest-edit', 'partySize' => old('party_size', $editGuest->party_size)])
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="table_name" label="{{ __('Table name') }}">
                                    <x-input id="guest-edit-table_name" name="table_name" value="{{ old('table_name', $editGuest->table_name) }}" maxlength="40" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="rsvp_status" label="{{ __('Reply') }}">
                                    <select id="guest-edit-rsvp_status" name="rsvp_status" class="form-select">
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->value }}" @selected(old('rsvp_status', $editGuest->rsvp_status->value) === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="1" id="guest-edit-is_vip" name="is_vip" @checked(old('is_vip', $editGuest->is_vip))>
                                    <label class="form-check-label" for="guest-edit-is_vip">{{ __('VIP guest') }}</label>
                                </div>
                            </div>
                        </div>
                        <x-field name="notes" label="{{ __('Notes') }}">
                            <textarea id="guest-edit-notes" name="notes" rows="3" class="form-control">{{ old('notes', $editGuest->notes) }}</textarea>
                        </x-field>
                        @if ($event->meal_preferences_enabled || filled($editGuest->meal_preference))
                            <x-field name="meal_preference" label="{{ __('Meal preference') }}">
                                <x-input id="guest-edit-meal_preference" name="meal_preference" value="{{ old('meal_preference', $editGuest->meal_preference) }}" maxlength="120" />
                            </x-field>
                        @endif
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button>{{ __('Save guest') }}</x-button>
                        </div>
                    </form>
                @else
                    <p class="text-body mb-0">{{ __('Select a guest to edit.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
