<form
    method="POST"
    action="{{ route('logout') }}"
    data-emca-native
    data-emca-sign-out-form
    data-emca-confirm-title="{{ __('Confirm sign out') }}"
    data-emca-confirm-ok="{{ __('Sign out') }}"
    data-emca-confirm-cancel="{{ __('Stay signed in') }}"
    data-emca-confirm="{{ __('Are you sure you want to sign out of your account?') }}"
>
    @csrf
    <button class="dropdown-item d-flex align-items-center gap-2 text-danger" type="button" data-emca-sign-out>
        <i class="fi fi-sr-exit scale-1x"></i> {{ __('Sign out') }}
    </button>
</form>
