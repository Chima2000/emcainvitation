@php
    $openHostModal = request()->routeIs('admin.users.index', 'admin.dashboard') && $errors->any();
@endphp

<div class="modal fade" id="onboardHostModal" tabindex="-1" aria-labelledby="onboardHostModalLabel" aria-hidden="true" @if ($openHostModal) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-3">
                <div>
                    <h5 class="modal-title" id="onboardHostModalLabel">{{ __('Onboard a host') }}</h5>
                    <p class="text-body mb-0 small">{{ __('Create the account. The host chooses a password and adds their location after signing in.') }}</p>
                    <p class="text-body mb-0 small">{{ __('A host who is already registered cannot be onboarded again.') }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-body">
                    @if ($openHostModal)
                        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                        <div class="d-none" data-emca-swal data-emca-swal-icon="error" data-emca-swal-title="{{ __('Denied') }}">{{ $errors->first() }}</div>
                    @endif
                    @include('admin.users.fields', ['user' => null, 'idPrefix' => 'onboard-host-', 'includePassword' => false])
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light waves-effect waves-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <x-button type="submit">{{ __('Create host') }}</x-button>
                </div>
            </form>
        </div>
    </div>
</div>

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('onboardHostModal');

            if (modal?.dataset.emcaOpen === '1' && window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        });
    </script>
@endPushOnce
