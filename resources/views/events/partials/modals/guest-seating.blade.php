@if ($event->moduleEnabled('seating'))
@php
    $open = ($openGuestModal ?? null) === 'seating';
@endphp
<div class="modal fade" id="guest-seating-modal" tabindex="-1" aria-labelledby="guest-seating-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-seating-modal-label">{{ __('Seating') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @include('events.partials.workspace-seating', ['seatingEmbedded' => true])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endif
