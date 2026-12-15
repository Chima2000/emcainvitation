@php
    use App\Support\GuestTicketPresets;

    $prefix = $prefix ?? 'guest-add';
    $partySize = (int) ($partySize ?? old('party_size', 1));
    $allowWakwe = GuestTicketPresets::showsWakwe($event);
    $selected = old('ticket_preset', GuestTicketPresets::keyFromPartySize($partySize, $allowWakwe && $partySize > 2));
    if (! in_array($selected, GuestTicketPresets::keysFor($event), true)) {
        $selected = GuestTicketPresets::keyFromPartySize($partySize, false);
    }
    $needsGroupSize = in_array($selected, [GuestTicketPresets::Group, GuestTicketPresets::Wakwe], true);
@endphp
<div class="mb-3" data-ticket-preset-root data-party-input="{{ $prefix }}-party_size">
    <span class="form-label d-block">{{ __('Headcount') }}</span>
    <div class="d-flex flex-wrap gap-2 mb-2" role="group" aria-label="{{ __('Headcount') }}">
        @foreach (GuestTicketPresets::keysFor($event) as $key)
            <div class="form-check form-check-inline">
                <input
                    class="form-check-input"
                    type="radio"
                    name="ticket_preset"
                    id="{{ $prefix }}-ticket-{{ $key }}"
                    value="{{ $key }}"
                    data-ticket-preset
                    data-party-size="{{ $key === GuestTicketPresets::Single ? 1 : ($key === GuestTicketPresets::Couple ? 2 : '') }}"
                    @checked($selected === $key)
                >
                <label class="form-check-label" for="{{ $prefix }}-ticket-{{ $key }}">{{ GuestTicketPresets::label($key) }}</label>
            </div>
        @endforeach
    </div>
    <x-field name="party_size" label="{{ __('Party size') }}">
        <x-input
            id="{{ $prefix }}-party_size"
            name="party_size"
            type="number"
            min="1"
            max="30"
            value="{{ $partySize }}"
            required
            data-ticket-party-size
            @if (! $needsGroupSize) readonly @endif
        />
    </x-field>
    <p class="small text-body mb-0 mt-1">
        @if ($allowWakwe)
            {{ __('Single is 1 seat, Couple is 2. Group or Wakwe lets you set how many seats.') }}
        @else
            {{ __('Single is 1 seat, Couple is 2. Group lets you set how many seats.') }}
        @endif
    </p>
</div>
@once
    @push('scripts')
        <script>
            document.addEventListener('change', (event) => {
                const input = event.target;
                if (!(input instanceof HTMLInputElement) || !input.matches('[data-ticket-preset]')) {
                    return;
                }

                const root = input.closest('[data-ticket-preset-root]');
                if (!root) {
                    return;
                }

                const party = root.querySelector('[data-ticket-party-size]');
                if (!(party instanceof HTMLInputElement)) {
                    return;
                }

                const fixed = input.dataset.partySize;
                if (fixed) {
                    party.value = fixed;
                    party.readOnly = true;
                } else {
                    party.readOnly = false;
                    if (Number(party.value) < 2) {
                        party.value = '4';
                    }
                    party.focus();
                }
            });
        </script>
    @endpush
@endonce
