@php
    $giftItems = $giftItems ?? collect();
@endphp
@if ($event->moduleEnabled('gift_registry') || filled($event->gift_registry_url))
    <div class="emca-panel mt-20" data-jp-gift-registry>
        <p class="jp-event-kicker mb-2">{{ __('Gift registry') }}</p>

        @if (session('gift_registry_notice'))
            <div class="alert alert-success" role="status">{{ session('gift_registry_notice') }}</div>
        @endif

        @error('item')
            <p class="form-error" role="alert">{{ $message }}</p>
        @enderror

        @if (filled($event->gift_registry_url))
            <p class="mb-3">
                <a href="{{ $event->gift_registry_url }}" target="_blank" rel="noopener">{{ __('Open external gift list') }}</a>
            </p>
        @endif

        @if ($event->moduleEnabled('gift_registry'))
            <p class="mb-3">{{ __('Reserve a gift so others know what is already covered.') }}</p>
            @forelse ($giftItems as $item)
                @php
                    $mine = $item->claims->contains(fn ($claim) => (int) $claim->guest_id === (int) $guest->id);
                    $remaining = $item->remaining();
                @endphp
                <div class="border-bottom py-2">
                    <div class="fw-semibold">{{ $item->title }}</div>
                    @if (filled($item->description))
                        <div class="small text-body">{{ $item->description }}</div>
                    @endif
                    <div class="small text-body">
                        {{ __('Available :remaining of :total', ['remaining' => $remaining, 'total' => $item->quantity]) }}
                    </div>
                    @if (filled($item->url))
                        <a class="small" href="{{ $item->url }}" target="_blank" rel="noopener">{{ __('View item') }}</a>
                    @endif
                    @if ($mine)
                        <p class="mb-0 mt-1 small">{{ __('You reserved this gift.') }}</p>
                    @elseif ($remaining > 0)
                        <form method="POST" action="{{ route('invitations.gift-registry.claim', [$guest->token, $item]) }}" class="mt-2">
                            @csrf
                            <div class="emca-honeypot" aria-hidden="true">
                                <label for="gift-website-{{ $item->id }}">{{ __('Website') }}</label>
                                <input type="text" name="website" id="gift-website-{{ $item->id }}" value="" tabindex="-1" autocomplete="off">
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Reserve') }}</button>
                        </form>
                    @else
                        <p class="mb-0 mt-1 small">{{ __('Fully reserved') }}</p>
                    @endif
                </div>
            @empty
                <p class="mb-0 text-body">{{ __('No gifts listed yet.') }}</p>
            @endforelse
        @endif
    </div>
@endif
