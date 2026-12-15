@extends('layouts.dashboard')

@section('title', __('Profile details'))
@section('heading', __('Profile details'))
@if ($user->isLead())
    @section('subheading', $profileRequired
        ? __('Add your location whenever you are ready.')
        : __('Update your location and address details.'))
@endif

@push('styles')
    <style>
        body.profile-edit-page .app-page-head {
            margin-bottom: 1.5rem;
        }

        .profile-edit-page-content {
            max-width: 820px;
            margin-inline: auto;
        }

        .profile-edit-page-content [data-step-jump] {
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
    <div class="profile-edit-page-content">
        <div class="row justify-content-center">
            <div class="col-12">
                @if ($user->isLead())
                    <div class="card">
                        <div class="card-body">
                            <form
                                method="POST"
                                action="{{ route('profile.update') }}"
                                data-multistep
                                data-location-form
                                data-locations-base="{{ url('/locations') }}"
                                data-profile-draft
                                data-profile-draft-key="emca-profile-draft:{{ $user->id }}"
                                data-start-step="{{ $errors->has('street') ? 1 : ($errors->has('address_line') ? 2 : 1) }}"
                            >
                                @csrf
                                @method('PUT')

                                <div class="d-flex flex-wrap gap-2 mb-4" aria-label="{{ __('Profile steps') }}">
                                    <button type="button" class="badge bg-primary border-0" data-step-indicator="1" data-step-jump="1">{{ __('1. Location') }}</button>
                                    <button type="button" class="badge bg-light text-dark border" data-step-indicator="2" data-step-jump="2">{{ __('2. Address') }}</button>
                                </div>
                                <p class="small text-body mb-3">{{ __('You can move between these steps. Your details stay here until you save.') }}</p>

                                <section data-step-panel="1">
                                    <h2 class="h6 mb-3">{{ __('Choose your location') }}</h2>
                                    <x-profile-location-fields :user="$user" :required-fields="true" id-prefix="profile-" />
                                    <div class="d-flex justify-content-end mt-4">
                                        <button type="button" class="btn btn-primary" data-step-next>{{ __('Continue') }} <i class="fi fi-rr-arrow-small-right ms-1"></i></button>
                                    </div>
                                </section>

                                <section data-step-panel="2" hidden>
                                    <div class="mb-3">
                                        <label class="form-label" for="profile-address-line">{{ __('House, building or landmark (optional)') }}</label>
                                        <input class="form-control @error('address_line') is-invalid @enderror" id="profile-address-line" type="text" name="address_line" value="{{ old('address_line', $user->address_line) }}" maxlength="255" data-draft-field>
                                        @error('address_line')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="d-flex justify-content-between gap-2 mt-4">
                                        <button type="button" class="btn btn-light" data-step-back>{{ __('Back') }}</button>
                                        <x-button data-step-submit>{{ __('Save and continue') }}</x-button>
                                    </div>
                                </section>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="card">
                        <div class="card-body">
                            <ul class="list-unstyled mb-0 d-grid gap-3">
                                <li>
                                    <span class="text-body d-block small">{{ __('Name') }}</span>
                                    <span class="fw-semibold">{{ $user->name }}</span>
                                </li>
                                <li>
                                    <span class="text-body d-block small">{{ __('Phone') }}</span>
                                    <span class="fw-semibold">{{ $user->localPhone() }}</span>
                                </li>
                                <li>
                                    <span class="text-body d-block small">{{ __('Email') }}</span>
                                    <span class="fw-semibold text-break">{{ $user->email }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
