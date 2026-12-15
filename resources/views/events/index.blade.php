@extends('layouts.dashboard')

@section('title', __('Events'))
@section('heading', __('Events'))
@section('subheading', __('Every gathering on this account.'))

@section('actions')
    <x-new-event variant="primary">
        <i class="fi fi-rr-plus me-1"></i> {{ __('New event') }}
    </x-new-event>
@endsection

@section('content')
    <style>
        .emca-event-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            padding: 0;
            border: 1px solid var(--bs-danger);
            border-radius: 50%;
            background: #fff;
            color: var(--bs-danger);
            font-size: 1rem;
            line-height: 1;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .emca-event-delete:hover,
        .emca-event-delete:focus-visible {
            background: var(--bs-danger);
            color: #fff;
        }

        .emca-event-delete:focus-visible {
            outline: 2px solid var(--bs-danger);
            outline-offset: 2px;
        }

        .emca-event-delete i {
            color: inherit;
        }

        .emca-event-delete-form {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
        }

        /* Keeps the first line clear of the delete button. */
        .emca-event-kicker {
            padding-right: 2.75rem;
        }

        /*
         * Phones and small tablets: compact tiles, two per row (left and right).
         * Selectors repeat the theme's own so these win without touching the theme file.
         */
        @media (max-width: 767.98px) {
            html[data-admin-theme="emca"] .emca-events-grid {
                --bs-gutter-x: 0.6rem;
                --bs-gutter-y: 0.6rem;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile {
                min-height: 0;
                margin-bottom: 0;
                border-radius: 12px;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile:hover,
            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile:focus-visible {
                transform: none;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile .card-body {
                gap: 3px;
                padding: 11px 11px 11px 14px;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile .card-body > p:first-child {
                padding-right: 0;
                font-size: 0.6rem;
                line-height: 1.3;
                letter-spacing: 0.03em;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile h2 {
                display: -webkit-box;
                -webkit-box-orient: vertical;
                -webkit-line-clamp: 3;
                overflow: hidden;
                margin-top: 2px !important;
                font-size: 0.95rem;
                line-height: 1.25;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile .card-body > p:not(:first-child) {
                font-size: 0.72rem;
                line-height: 1.3;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile .card-body > p.text-break {
                display: -webkit-box;
                -webkit-box-orient: vertical;
                -webkit-line-clamp: 2;
                overflow: hidden;
            }

            html[data-admin-theme="emca"] .emca-events-grid a.card.emca-event-tile .card-body > p:last-child {
                margin-top: auto !important;
                padding-top: 4px;
                padding-right: 2.5rem;
                font-size: 0.72rem;
            }

            /* The delete button sits at the bottom right, beside the guest count. */
            .emca-event-delete-form {
                top: auto;
                bottom: 0.4rem;
                right: 0.4rem;
            }

            .emca-event-delete {
                width: 2.1rem;
                height: 2.1rem;
                font-size: 0.9rem;
            }
        }
    </style>
    <div class="row emca-events-grid">
        @forelse ($events as $event)
            @php($palette = $event->listCardPalette())
            @php($isDraft = $event->status === \App\EventStatus::Draft)
            <div class="col-6 col-md-4">
                <div class="position-relative h-100">
                <a href="{{ route('events.show', $event) }}" class="card emca-event-tile text-decoration-none h-100" style="--event-paper: {{ $palette['paper'] }}; --event-ink: {{ $palette['ink'] }}; --event-accent: {{ $palette['accent'] }};">
                    <div class="card-body">
                        <p class="emca-event-kicker text-uppercase text-2xs fw-semibold text-muted mb-2">{{ $event->type->label() }}, {{ $event->status->label() }}</p>
                        <h2 class="h4 mb-1 text-break">{{ $event->title }}</h2>
                        <p class="text-body mb-3 text-break">{{ $event->hostsLabel() }}</p>
                        <p class="mb-1">
                            <span class="d-none d-md-inline">{{ $event->event_date->timezone(config('app.timezone'))->translatedFormat('l, j F Y, g:i A') }}</span>
                            <span class="d-md-none">{{ $event->event_date->timezone(config('app.timezone'))->translatedFormat('j M Y, g:i A') }}</span>
                        </p>
                        <p class="text-body mb-3 text-break">{{ $event->venue }}</p>
                        <p class="fw-semibold mb-0">{{ trans_choice(':count guest|:count guests', $event->guests_count) }}</p>
                        @if ($isDraft)
                            <p class="small text-primary fw-semibold mb-0 mt-3">{{ __('Continue editing') }}</p>
                        @endif
                    </div>
                </a>
                @can('delete', $event)
                    @php($archiveOnDelete = $event->archivesInsteadOfDeleting())
                    <form
                        method="POST"
                        action="{{ route('events.destroy', $event) }}"
                        class="emca-event-delete-form"
                        data-event-delete-form
                        data-emca-confirm-title="{{ $archiveOnDelete ? __('Archive this event?') : __('Delete this event?') }}"
                        data-emca-confirm-ok="{{ $archiveOnDelete ? __('Yes, archive') : __('Yes, delete') }}"
                        data-emca-confirm="{{ $archiveOnDelete
                            ? __('Archive ":title"? Guest records stay, but invitation and door links stop working. Delete again later to remove it for good.', ['title' => $event->title])
                            : __('Delete ":title" and its guest list? This cannot be undone.', ['title' => $event->title]) }}"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="emca-event-delete" title="{{ $archiveOnDelete ? __('Archive event') : __('Delete event') }}" aria-label="{{ $archiveOnDelete ? __('Archive event') : __('Delete event') }}: {{ $event->title }}">
                            <i class="fi fi-rr-trash" aria-hidden="true"></i>
                        </button>
                    </form>
                @endcan
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <p class="text-body mb-3">{{ __('No events yet.') }}</p>
                        <x-new-event variant="primary">
                            <i class="fi fi-rr-plus me-1"></i> {{ __('Create event') }}
                        </x-new-event>
                    </div>
                </div>
            </div>
        @endforelse
    </div>
    <div class="mt-3">{{ $events->links('pagination::bootstrap-5') }}</div>
@endsection
