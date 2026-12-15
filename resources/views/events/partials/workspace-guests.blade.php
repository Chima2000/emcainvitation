{{-- Guest management module (workspace page). --}}
@php
    $control = $control ?? 'form-select';
    $tz = $event->scheduleTimezone();
    $rsvpFilter = $rsvpFilter ?? '';
    $openGuestModal = $openGuestModal ?? null;
    $editGuest = $editGuest ?? null;
@endphp
<section id="guests" class="mt-1">
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="flex-grow-1">
                <h2 class="h6 mb-1">{{ __('Guest signup link') }}</h2>
                <p class="mb-0 text-body">{{ __('Share this link so people can add themselves (and an optional pledge).') }}</p>
                <code class="d-block mt-2 text-break" data-registration-url>{{ $event->registrationUrl() }}</code>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary" data-copy-registration-url data-copied="{{ __('Link copied') }}"><i class="fi fi-rr-copy me-1" aria-hidden="true"></i>{{ __('Copy link') }}</button>
                <a class="btn btn-outline-primary" href="{{ $event->registrationUrl() }}" target="_blank" rel="noopener"><i class="fi fi-rr-eye me-1" aria-hidden="true"></i>{{ __('Open form') }}</a>
                <form method="POST" action="{{ route('events.registration.rotate', $event) }}" data-emca-confirm="{{ __('Create a new signup link? The old link will stop working.') }}">
                    @csrf
                    <button type="submit" class="btn btn-light"><i class="fi fi-rr-rotate-right me-1" aria-hidden="true"></i>{{ __('New link') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            [__('Guests'), $event->guests_count, 'bg-primary', 'fi-sr-users'],
            [\App\RsvpStatus::Pending->label(), $event->pending_count, 'bg-warning', 'fi-sr-clock'],
            [\App\RsvpStatus::Attending->label(), $event->attending_count, 'bg-success', 'fi-sr-user-add'],
            [\App\RsvpStatus::Declined->label(), $event->declined_count, 'bg-secondary', 'fi-sr-cross'],
        ] as [$label, $value, $tone, $icon])
            <div class="col-6 col-lg-3">
                <div class="card {{ $tone }} bg-opacity-05 shadow-none border-0 h-100">
                    <div class="card-body py-3">
                        <div class="avatar avatar-sm {{ $tone }} rounded-circle text-white mb-2">
                            <i class="fi {{ $icon }}"></i>
                        </div>
                        <h3 class="mb-0 h4">{{ $value }}</h3>
                        <p class="mb-0 small">{{ $label }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <form method="GET" action="{{ route('events.guests.index', $event) }}" class="d-flex flex-wrap align-items-center gap-2 flex-grow-1" id="guest-filters">
                <input name="q" value="{{ request('q') }}" placeholder="{{ __('Name, phone, or card') }}" class="form-control form-control-sm" style="width: 11rem; max-width: 100%;" aria-label="{{ __('Name, phone, or card') }}">
                <div class="emca-filter-pills" role="group" aria-label="{{ __('Reply') }}">
                    <a href="{{ route('events.guests.index', array_filter(['event' => $event, 'q' => request('q') ?: null, 'vip' => $vipOnly ? 1 : null])) }}" @class(['active' => $rsvpFilter === ''])>{{ __('All') }}</a>
                    @foreach (\App\RsvpStatus::cases() as $status)
                        <a
                            href="{{ route('events.guests.index', array_filter(['event' => $event, 'q' => request('q') ?: null, 'rsvp' => $status->value, 'vip' => $vipOnly ? 1 : null])) }}"
                            @class(['active' => $rsvpFilter === $status->value])
                        >{{ $status->label() }}</a>
                    @endforeach
                </div>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" value="1" id="vip-filter" name="vip" @checked($vipOnly ?? false) onchange="this.form.requestSubmit()">
                    <label class="form-check-label small" for="vip-filter">{{ __('VIP only') }}</label>
                </div>
                @if ($rsvpFilter !== '')
                    <input type="hidden" name="rsvp" value="{{ $rsvpFilter }}">
                @endif
                <x-button variant="secondary" class="btn-sm text-nowrap flex-shrink-0"><i class="fi fi-rr-search me-1" aria-hidden="true"></i>{{ __('Search') }}</x-button>
            </form>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#guest-add-modal">
                    <i class="fi fi-rr-user-add me-1" aria-hidden="true"></i>{{ __('Add guest') }}
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#guest-import-modal">
                    <i class="fi fi-rr-file-import me-1" aria-hidden="true"></i>{{ __('Import CSV') }}
                </button>
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#guest-group-modal">
                    {{ __('Guest groups') }}
                </button>
                @if ($event->moduleEnabled('seating'))
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#guest-seating-modal">
                        <i class="fi fi-rr-apps me-1" aria-hidden="true"></i>{{ __('Seating') }}
                    </button>
                @endif
                @if ($event->moduleEnabled('guestbook'))
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#guest-guestbook-modal">
                        <i class="fi fi-rr-comment me-1" aria-hidden="true"></i>{{ __('Guestbook') }}
                    </button>
                @endif
                @if ($event->moduleEnabled('guest_gala'))
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#guest-gala-modal">
                        <i class="fi fi-rr-picture me-1" aria-hidden="true"></i>{{ __('Guest Gala') }}
                    </button>
                @endif
                @if ($event->moduleEnabled('gift_registry'))
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#guest-gift-registry-modal">
                        <i class="fi fi-rr-gift me-1" aria-hidden="true"></i>{{ __('Gift registry') }}
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive emca-data-panel" data-simplebar>
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Guest') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Gender') }}</th>
                        <th>{{ __('Card') }}</th>
                        <th>{{ __('Reply') }}</th>
                        <th>{{ __('Door') }}</th>
                        <th class="text-center">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guests as $guest)
                        <tr>
                            <td>
                                <p class="fw-semibold mb-0">{{ $guest->name }}@if ($guest->is_vip) <span class="badge text-bg-warning">{{ __('VIP') }}</span>@endif</p>
                                @if ($guest->phone)
                                    <p class="text-body mb-0">{{ $guest->phone }}</p>
                                @endif
                                @if ($guest->table_name)
                                    <p class="text-body mb-0">{{ __('Table') }} {{ $guest->table_name }}</p>
                                @endif
                                @if (filled($guest->meal_preference))
                                    <p class="text-body mb-0">{{ __('Meal') }}: {{ $guest->meal_preference }}</p>
                                @endif
                            </td>
                            <td>{{ $guest->email ?: '—' }}</td>
                            <td>{{ $guest->gender?->label() ?? '—' }}</td>
                            <td class="font-monospace">
                                @if ($guest->cardIsIssued())
                                    {{ $guest->serial }}
                                @else
                                    <span class="text-body">{{ __('Waiting for payment') }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $guest->rsvp_status->label() }}, {{ $guest->party_size }}
                                <span class="d-block text-body">{{ $guest->opened_at ? __('Opened :date', ['date' => $guest->opened_at->timezone($tz)->translatedFormat('j M, g:i A')]) : __('Not opened') }}</span>
                            </td>
                            <td>{{ $guest->checked_in_at ? $guest->checked_in_at->timezone($tz)->translatedFormat('j M, g:i A') : __('Not yet') }}</td>
                            <td class="text-center">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light btn-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Action') }}">
                                        <i class="fi fi-rr-menu-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        @if ($guest->cardIsIssued())
                                            @if ($guest->whatsAppUrl())
                                                <li><a class="dropdown-item" href="{{ $guest->whatsAppUrl() }}" target="_blank" rel="noopener"><i class="fi fi-brands-whatsapp me-2"></i>{{ __('WhatsApp') }}</a></li>
                                            @endif
                                            @if ($guest->smsUrl())
                                                <li><a class="dropdown-item" href="{{ $guest->smsUrl() }}"><i class="fi fi-rr-comment me-2"></i>{{ __('SMS') }}</a></li>
                                            @endif
                                            <li><button type="button" class="dropdown-item" data-copy="{{ route('invitations.show', $guest->token) }}" data-copied="{{ __('Copied') }}">{{ __('Copy link') }}</button></li>
                                            <li>
                                                <form method="POST" action="{{ route('events.guests.regenerate-token', [$event, $guest]) }}" data-emca-confirm="{{ __('Renew this invitation link? The old link will stop working.') }}">
                                                    @csrf
                                                    <button class="dropdown-item" type="submit">{{ __('Renew invitation link') }}</button>
                                                </form>
                                            </li>
                                        @elseif ($guest->claimUrl())
                                            <li><button type="button" class="dropdown-item" data-copy="{{ $guest->claimUrl() }}" data-copied="{{ __('Copied') }}">{{ __('Copy payment status link') }}</button></li>
                                        @endif
                                        <li>
                                            <a class="dropdown-item" href="{{ route('events.guests.index', ['event' => $event, 'edit' => $guest->getRouteKey()]) }}">{{ __('Edit') }}</a>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('events.guests.destroy', [$event, $guest]) }}" data-emca-confirm-title="{{ __('Remove this guest?') }}" data-emca-confirm-ok="{{ __('Yes, remove') }}" data-emca-confirm="{{ __('Remove :name?', ['name' => $guest->name]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="dropdown-item text-danger" type="submit">{{ __('Remove') }}</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-body" colspan="7">{{ __('No guests match this list.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($guests->hasPages())
            <div class="card-footer">{{ $guests->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</section>

@include('events.partials.modals.guest-add')
@include('events.partials.modals.guest-import')
@include('events.partials.modals.guest-group')
@include('events.partials.modals.guest-edit')
@include('events.partials.modals.guest-seating')
@include('events.partials.modals.guest-guestbook')
@include('events.partials.modals.guest-gala')
@include('events.partials.modals.guest-gift-registry')

<script>
    document.addEventListener('change', (event) => {
        const select = event.target.closest('[data-contact-fill]');

        if (! select) {
            return;
        }

        const option = select.selectedOptions[0];
        const form = select.closest('form');

        if (! option || ! form || option.value === '') {
            return;
        }

        ['name', 'phone', 'email', 'gender'].forEach((name) => {
            const field = form.querySelector(`[name="${name}"]`);
            const value = option.dataset[name] || '';

            if (field && value !== '') {
                field.value = value;
            }
        });
    });
</script>
