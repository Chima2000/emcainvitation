@if ($event->moduleEnabled('guestbook'))
    @php
        $wishes = $wishes ?? collect();
    @endphp
    <div class="emca-panel mt-20" data-jp-guestbook>
        <p class="jp-event-kicker mb-2">{{ __('Guestbook') }}</p>
        <p class="mb-3">{{ __('Leave a short message for the hosts.') }}</p>

        @if (session('guestbook_notice'))
            <div class="alert alert-success" role="status">{{ session('guestbook_notice') }}</div>
        @endif

        @error('body')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('invitations.guestbook.store', $guest->token) }}" class="emca-form mb-4">
            @csrf
            <div class="emca-honeypot" aria-hidden="true">
                <label for="guestbook-website">{{ __('Website') }}</label>
                <input type="text" name="website" id="guestbook-website" value="" tabindex="-1" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label" for="guestbook-body">{{ __('Your message') }}</label>
                <textarea
                    class="form-control"
                    id="guestbook-body"
                    name="body"
                    rows="3"
                    maxlength="1000"
                    required
                >{{ old('body') }}</textarea>
            </div>
            <x-site-button>{{ __('Send message') }}</x-site-button>
        </form>

        @if ($wishes->isNotEmpty())
            <div class="jp-event-kicker mb-2">{{ __('Recent messages') }}</div>
            <ul class="list-unstyled mb-0">
                @foreach ($wishes as $wish)
                    <li class="border-bottom py-2">
                        <div class="fw-semibold">{{ $wish->guest?->name ?? __('Guest') }}</div>
                        <p class="mb-0" style="white-space: pre-wrap;">{{ $wish->body }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
