@php
    $open = ($openGuestModal ?? null) === 'import';
@endphp
<div class="modal fade" id="guest-import-modal" tabindex="-1" aria-labelledby="guest-import-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="guest-import-modal-label">{{ __('Import a CSV') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @if (auth()->user()->isLead())
                    <p class="text-body">{{ __('A trial can list :count guests.', ['count' => \App\Models\Event::TrialGuestLimit]) }}</p>
                @endif
                @if (auth()->user()->isLead() && $event->trialGuestsRemaining() === 0)
                    @include('partials.trial-lock')
                @else
                    <form method="POST" action="{{ route('events.guests.import', $event) }}" enctype="multipart/form-data">
                        @csrf
                        <p class="text-body">{{ __('Use the template so each column matches a guest field: name, phone, email, gender, party_size, notes, table_name, is_vip. A header row is optional. Gender is female, male, other, or prefer_not_to_say. VIP accepts yes or 1. Party size is seats (1 = Single, 2 = Couple, 3+ = Group).') }}</p>
                        @if ($pledgeGate ?? false)
                            <p class="text-body">{{ __('For contribution events, add a pledge_tier column with the level label or amount. Cards stay locked until you mark each pledge Received.') }}</p>
                        @endif
                        <p><a href="{{ route('events.guests.template', $event) }}">{{ __('Download the CSV template') }}</a></p>
                        <x-field name="file" label="{{ __('File') }}">
                            <input id="guest-import-file" name="file" type="file" accept=".csv,.txt" class="form-control" required>
                        </x-field>
                        @error('file')
                            <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                        @enderror
                        @if (session('import_errors'))
                            <div class="alert alert-warning" role="status">
                                <strong class="d-block mb-2">{{ __('Some rows need a fix') }}</strong>
                                <ul class="mb-0 small">
                                    @foreach (session('import_errors') as $importError)
                                        <li>{{ __('Row :row: :message', ['row' => $importError['row'] ?? '?', 'message' => $importError['message'] ?? '']) }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <x-button variant="secondary">{{ __('Import guests') }}</x-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
