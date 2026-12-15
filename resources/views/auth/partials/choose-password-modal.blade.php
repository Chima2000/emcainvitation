@php
    $passwordErrors = $errors->hasAny(['password', 'password_confirmation']);
@endphp

<div
    class="modal fade"
    id="choosePasswordModal"
    tabindex="-1"
    aria-labelledby="choosePasswordModalLabel"
    aria-hidden="true"
    data-bs-backdrop="static"
    data-bs-keyboard="false"
    data-emca-open="1"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-3">
                <div>
                    <h5 class="modal-title" id="choosePasswordModalLabel">{{ __('Choose your password') }}</h5>
                    <p class="text-body mb-0 small">{{ __('The temporary password was only for signing in. Choose a password you will use from now on.') }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    @if ($passwordErrors)
                        <div class="alert alert-danger" role="alert">{{ $errors->first('password') ?: $errors->first('password_confirmation') }}</div>
                        <div class="d-none" data-emca-swal data-emca-swal-icon="error" data-emca-swal-title="{{ __('Denied') }}">{{ $errors->first('password') ?: $errors->first('password_confirmation') }}</div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label" for="choose-password">{{ __('New password') }}</label>
                        <x-password-input id="choose-password" name="password" strength autocomplete="new-password" required />
                        <p class="form-text mb-0">{{ __('Use more than 8 characters, with an uppercase letter, a number, and a symbol.') }}</p>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="choose-password-confirmation">{{ __('Repeat password') }}</label>
                        <x-password-input id="choose-password-confirmation" name="password_confirmation" autocomplete="new-password" required />
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-light waves-effect waves-light" form="choose-password-sign-out">{{ __('Sign out') }}</button>
                    <x-button type="submit">{{ __('Save password') }}</x-button>
                </div>
            </form>
            <form id="choose-password-sign-out" method="POST" action="{{ route('logout') }}" data-emca-native hidden>
                @csrf
            </form>
        </div>
    </div>
</div>
