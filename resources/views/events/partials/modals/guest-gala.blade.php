@if ($event->moduleEnabled('guest_gala'))
@php
    $open = ($openGuestModal ?? null) === 'guest-gala';
    $photos = $galaPhotos ?? collect();
@endphp
<div class="modal fade" id="guest-gala-modal" tabindex="-1" aria-labelledby="guest-gala-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-gala-modal-label">{{ __('Guest Gala') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if (session('gala_notice'))
                    <div class="alert alert-success" role="status" data-emca-dismiss>{{ session('gala_notice') }}</div>
                @endif
                <p class="text-body">{{ __('Guests can add photos from their invitation link. Only you see this gallery in v1.') }}</p>
                @if ($photos->isEmpty())
                    <p class="text-body mb-0">{{ __('No guest photos yet.') }}</p>
                @else
                    <div class="row g-3 emca-data-panel" data-simplebar>
                        @foreach ($photos as $photo)
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="card h-100">
                                    <img
                                        src="{{ $photo->publicUrl() }}"
                                        alt="{{ $photo->caption ?: __('Guest photo') }}"
                                        class="card-img-top"
                                        style="aspect-ratio: 1 / 1; object-fit: cover;"
                                        loading="lazy"
                                    >
                                    <div class="card-body p-2">
                                        <div class="fw-semibold small">{{ $photo->guest?->name ?? __('Guest') }}</div>
                                        @if (filled($photo->caption))
                                            <div class="text-body small">{{ $photo->caption }}</div>
                                        @endif
                                        <form
                                            method="POST"
                                            action="{{ route('events.guest-gala.destroy', [$event, $photo]) }}"
                                            class="mt-2"
                                            data-emca-confirm="{{ __('Remove this photo?') }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Remove') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endif
