@if ($event->moduleEnabled('guestbook'))
@php
    $open = ($openGuestModal ?? null) === 'guestbook';
    $wishes = $guestbookWishes ?? collect();
@endphp
<div class="modal fade" id="guest-guestbook-modal" tabindex="-1" aria-labelledby="guest-guestbook-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-guestbook-modal-label">{{ __('Guestbook') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if (session('guestbook_notice'))
                    <div class="alert alert-success" role="status" data-emca-dismiss>{{ session('guestbook_notice') }}</div>
                @endif
                <p class="text-body">{{ __('Guests leave messages from their invitation link. They also appear on the public invitation page.') }}</p>
                @if ($wishes->isEmpty())
                    <p class="text-body mb-0">{{ __('No messages yet.') }}</p>
                @else
                    <ul class="list-unstyled mb-0 emca-data-panel" data-simplebar>
                        @foreach ($wishes as $wish)
                            <li class="border rounded p-3 mb-2">
                                <div class="d-flex flex-wrap justify-content-between gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $wish->guest?->name ?? __('Guest') }}</div>
                                        <p class="mb-0 mt-1" style="white-space: pre-wrap;">{{ $wish->body }}</p>
                                        <div class="small text-body mt-1">{{ $wish->created_at?->timezone($event->scheduleTimezone())->translatedFormat('j M Y, g:i A') }}</div>
                                    </div>
                                    <form
                                        method="POST"
                                        action="{{ route('events.guestbook.destroy', [$event, $wish]) }}"
                                        data-emca-confirm="{{ __('Remove this message?') }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
@endif
