@extends('layouts.auth')

@section('title', __('Your location').' | '.config('app.name'))
@section('heading', __('Your location'))
@section('subheading', __('Tell us where you are. Your account is created only after you pay for a subscription.'))

@section('content')
    <form
        method="POST"
        action="{{ route('register.profile.update') }}"
        data-multistep
        data-location-form
        data-locations-base="{{ url('/locations') }}"
        data-profile-draft
        data-profile-draft-key="emca-signup-profile-draft"
        data-start-step="{{ $errors->hasAny(['street', 'address_line']) ? 2 : 1 }}"
    >
        @csrf
        @method('PUT')

        <div class="d-flex flex-wrap gap-2 mb-3" aria-label="{{ __('Profile steps') }}">
            <button type="button" class="badge bg-primary border-0" data-step-indicator="1" data-step-jump="1">{{ __('1. Location') }}</button>
            <button type="button" class="badge bg-light text-dark border" data-step-indicator="2" data-step-jump="2">{{ __('2. Address') }}</button>
        </div>
        <p class="form-text mb-3">{{ __('You can move between these steps. Details stay here until you continue to payment.') }}</p>

        <section data-step-panel="1">
            <x-profile-location-fields :user="$draft" :required-fields="true" id-prefix="signup-" />
            <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-primary w-100" data-step-next>{{ __('Continue') }}</button>
            </div>
        </section>

        <section data-step-panel="2" hidden>
            <div class="mb-3">
                <label class="form-label" for="signup-street">{{ __('Street / road') }}</label>
                <input class="form-control @error('street') is-invalid @enderror" id="signup-street" type="text" name="street" value="{{ old('street', $draft->street) }}" autocomplete="street-address" maxlength="180" data-step-required data-draft-field>
                @error('street')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="signup-address-line">{{ __('House, building or landmark (optional)') }}</label>
                <input class="form-control @error('address_line') is-invalid @enderror" id="signup-address-line" type="text" name="address_line" value="{{ old('address_line', $draft->address_line) }}" maxlength="255" data-draft-field>
                @error('address_line')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="d-flex justify-content-between gap-2 mt-4">
                <button type="button" class="btn btn-light" data-step-back>{{ __('Back') }}</button>
                <button type="submit" class="btn btn-primary" data-step-submit>{{ __('Continue to payment') }}</button>
            </div>
        </section>
    </form>
@endsection
