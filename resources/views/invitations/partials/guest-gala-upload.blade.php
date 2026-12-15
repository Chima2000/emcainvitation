@if ($event->moduleEnabled('guest_gala'))
    <div class="emca-panel mt-20" data-jp-gala>
        <p class="jp-event-kicker mb-2">{{ __('Guest Gala') }}</p>
        <p class="mb-3">{{ __('Share a photo from the day. The host will see it in the event gallery.') }}</p>

        @if (session('gala_notice'))
            <div class="alert alert-success" role="status">{{ session('gala_notice') }}</div>
        @endif

        @error('photo')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror
        @error('caption')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror

        <form
            method="POST"
            action="{{ route('invitations.gala.store', $guest->token) }}"
            enctype="multipart/form-data"
            class="emca-form"
        >
            @csrf
            <div class="emca-honeypot" aria-hidden="true">
                <label for="gala-website">{{ __('Website') }}</label>
                <input type="text" name="website" id="gala-website" value="" tabindex="-1" autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label" for="gala-photo">{{ __('Photo') }}</label>
                <input
                    class="form-control"
                    type="file"
                    id="gala-photo"
                    name="photo"
                    accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                    required
                >
            </div>
            <div class="mb-3">
                <label class="form-label" for="gala-caption">{{ __('Caption (optional)') }}</label>
                <input class="form-control" type="text" id="gala-caption" name="caption" maxlength="200" value="{{ old('caption') }}">
            </div>
            <x-site-button>{{ __('Add photo') }}</x-site-button>
        </form>
    </div>
@endif
