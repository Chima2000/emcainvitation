@extends('layouts.auth')

@section('title', __('Create an account').' | '.config('app.name'))
@section('heading', __('Create an account'))
@section('subheading', __('Sign up to start a guest list.'))

@section('content')
    <form method="POST" action="{{ route('register') }}" data-terms-form data-terms-alert="{{ __('Please read and accept the terms and conditions.') }}">
        @csrf
        <div class="text-center mb-3">
            @if (! empty($chosenPlan))
                <p class="alert alert-info py-2 mb-2" role="status">{{ __('You chose the :plan hosting plan. Verify your phone, then pay to create the account. You can add your location after you sign in.', ['plan' => $chosenPlan->label()]) }}</p>
            @endif
            <p class="form-text mb-0">{{ __('Enter your details to start. Your account is created only after subscription payment.') }}</p>
        </div>
        <div class="row g-2">
            <div class="col-6 mb-4">
                <label class="form-label" for="first_name">{{ __('First name') }}</label>
                <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name') }}" placeholder="{{ __('First name') }}" autocomplete="given-name" required autofocus>
                @error('first_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-6 mb-4">
                <label class="form-label" for="last_name">{{ __('Last name') }}</label>
                <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name') }}" placeholder="{{ __('Last name') }}" autocomplete="family-name" required>
                @error('last_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="row g-2">
            <div class="col-6 mb-4">
                <label class="form-label" for="phone">{{ __('Phone') }}</label>
                <x-phone-input id="phone" name="phone" value="{{ old('phone', '+255') }}" placeholder="+255692586046" inputmode="tel" autocomplete="tel" required />
                <p class="form-text mb-0">{{ __('Enter 10 digits starting with 0 or 12 digits starting with 255, for example 0692586046 or 255692586046.') }}</p>
                @error('phone')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-6 mb-4">
                <label class="form-label" for="email">{{ __('Email') }}</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="info@example.com" autocomplete="email" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">{{ __('Password') }}</label>
            <x-password-input id="password" name="password" placeholder="********" autocomplete="new-password" :strength="true" required />
            <p class="form-text mb-0">{{ __('Use more than 8 characters, with an uppercase letter, a number, and a symbol.') }}</p>
            @foreach ($errors->get('password') as $message)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @endforeach
        </div>
        <div class="mb-4">
            <label class="form-label" for="password_confirmation">{{ __('Repeat password') }}</label>
            <x-password-input id="password_confirmation" name="password_confirmation" placeholder="********" autocomplete="new-password" required />
        </div>
        <div class="form-check text-start mb-3">
            <input
                class="form-check-input @error('terms') is-invalid @enderror"
                type="checkbox"
                name="terms"
                id="terms"
                value="1"
                data-terms-accept
                @checked(old('terms'))
            >
            <label class="form-check-label" for="terms">
                {{ __('I have read and accept the') }}
                <a href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('Terms and conditions') }}</a>
                {{ __('and') }}
                <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('Privacy policy') }}</a>.
            </label>
            @error('terms')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-3">
            <button type="submit" class="btn btn-primary waves-effect waves-light w-100">{{ __('Create account') }}</button>
        </div>
        <p class="mb-0 text-center">{{ __('Already have an account?') }} <a href="{{ route('login', array_filter(['template' => session(\App\Support\ChosenInvitationTemplate::SessionKey)])) }}">{{ __('Sign in') }}</a></p>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('[data-terms-form]');

            if (! form) {
                return;
            }

            const checkbox = form.querySelector('[data-terms-accept]');

            if (! checkbox || checkbox.checked) {
                return;
            }

            event.preventDefault();
            window.emcaAlert({ icon: 'warning', text: form.dataset.termsAlert || '' });
            checkbox.focus();
        });
    </script>
@endpush
