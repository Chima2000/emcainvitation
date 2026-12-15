@php
    $control = $control ?? 'form-select';
    $open = ($openGuestModal ?? null) === 'add';
@endphp
<div class="modal fade" id="guest-add-modal" tabindex="-1" aria-labelledby="guest-add-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-add-modal-label">{{ __('Add a guest') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if (auth()->user()->isLead() && $event->trialGuestsRemaining() === 0)
                    @include('partials.trial-lock')
                @else
                    <form method="POST" action="{{ route('events.guests.store', $event) }}">
                        @csrf
                        @if ($contacts->isNotEmpty())
                            <x-field name="contact_id" label="{{ __('From the contact book') }}">
                                <select id="guest-add-contact_id" name="contact_id" class="{{ $control }}" data-contact-fill>
                                    <option value="">{{ __('Type a new guest') }}</option>
                                    @foreach ($contacts as $contact)
                                        <option value="{{ $contact->id }}" data-name="{{ $contact->name }}" data-phone="{{ $contact->phone }}" data-email="{{ $contact->email }}" data-gender="{{ $contact->gender?->value }}" @selected((string) old('contact_id') === (string) $contact->id)>{{ $contact->name }}{{ $contact->phone ? ' · '.$contact->phone : '' }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                            <p class="text-body"><a href="{{ route('contacts.index') }}">{{ __('Contact book') }}</a></p>
                        @else
                            <p class="text-body"><a href="{{ route('contacts.index') }}">{{ __('Contact book') }}</a></p>
                        @endif
                        <x-field name="name" label="{{ __('Name') }}">
                            <x-input id="guest-add-name" name="name" value="{{ old('name') }}" required />
                        </x-field>
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="phone" label="{{ __('Phone') }}">
                                    <x-input id="guest-add-phone" name="phone" value="{{ old('phone') }}" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="email" label="{{ __('Email') }}">
                                    <x-input id="guest-add-email" name="email" type="email" value="{{ old('email') }}" />
                                </x-field>
                            </div>
                        </div>
                        <x-field name="gender" label="{{ __('Gender') }}">
                            <select id="guest-add-gender" name="gender" class="form-select">
                                <option value="">{{ __('Prefer not to say') }}</option>
                                @foreach (\App\GuestGender::cases() as $gender)
                                    <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>{{ $gender->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        @include('events.partials.guest-ticket-preset', ['prefix' => 'guest-add', 'partySize' => old('party_size', 1)])
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="table_name" label="{{ __('Table name') }}">
                                    <x-input id="guest-add-table_name" name="table_name" value="{{ old('table_name') }}" maxlength="40" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="rsvp_status" label="{{ __('Reply') }}">
                                    <select id="guest-add-rsvp_status" name="rsvp_status" class="{{ $control }}">
                                        @foreach (\App\RsvpStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected(old('rsvp_status', \App\RsvpStatus::Pending->value) === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" value="1" id="guest-add-is_vip" name="is_vip" @checked(old('is_vip'))>
                                    <label class="form-check-label" for="guest-add-is_vip">{{ __('VIP guest') }}</label>
                                </div>
                            </div>
                        </div>
                        <x-field name="notes" label="{{ __('Notes') }}">
                            <textarea id="guest-add-notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                        </x-field>
                        @if ($pledgeGate ?? false)
                            <x-field name="pledge_tier_id" label="{{ __('Contribution level') }}">
                                @if (($pledgeTiers ?? collect())->isEmpty())
                                    <p class="text-body mb-0">{{ __('Add contribution tiers on the Pledges page before inviting guests.') }}</p>
                                @else
                                    <select id="guest-add-pledge_tier_id" name="pledge_tier_id" class="{{ $control }}" required>
                                        <option value="">{{ __('Select a level') }}</option>
                                        @foreach ($pledgeTiers as $tier)
                                            <option value="{{ $tier->id }}" @selected((string) old('pledge_tier_id') === (string) $tier->id)>
                                                {{ $tier->label }} · TZS {{ number_format($tier->amount) }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </x-field>
                        @endif
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button>{{ __('Add guest') }}</x-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
