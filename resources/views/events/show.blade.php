@extends('layouts.dashboard')

@section('title', $event->title)
@section('heading', $event->title)

@php
    $tz = $event->scheduleTimezone();
    $when = $event->event_date->timezone($tz)->translatedFormat('l, j F Y, g:i A');
    $statusBits = $event->status->label();
    if ($event->isOngoing()) {
        $statusBits .= ' · '.__('Ongoing');
    }
    if ($event->isCompletedDerived()) {
        $statusBits .= ' · '.__('Completed');
    }
    $workspaceSubheading = $event->type->label().', '.$statusBits.' · '.$event->hostsLabel().', '.$when.' · '.$event->venue;
    $modulePills = collect([
        'overview' => __('Overview'),
        'guests' => __('Guests'),
        'analytics' => __('Analytics'),
        'committees' => __('Committees'),
        'check-in' => __('Door'),
        'messages' => __('Messages'),
        'pledges' => __('Pledges'),
        'budget' => __('Budget'),
        'tasks' => __('Tasks'),
        'vendors' => __('Vendors'),
        'settings' => __('Settings'),
    ])->filter(function (string $label, string $id) use ($event): bool {
        return match ($id) {
            'overview', 'guests', 'analytics', 'settings' => true,
            'check-in' => $event->moduleEnabled('check_in'),
            'committees' => $event->moduleEnabled('committees'),
            'messages' => $event->moduleEnabled('messages'),
            'pledges' => $event->moduleEnabled('pledges'),
            'budget' => $event->moduleEnabled('budget'),
            'tasks' => $event->moduleEnabled('tasks'),
            'vendors' => $event->moduleEnabled('vendors'),
            default => true,
        };
    });
@endphp

@section('subheading', $workspaceSubheading)

@section('content')
    @if ($event->needsScheduleChangeNotice())
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4" role="status" data-schedule-change-notice>
            <div>
                <strong class="d-block">{{ __('Date or venue changed after publish') }}</strong>
                <p class="mb-0 small">{{ __('Guests are not notified automatically. Send an update yourself (Messages) with the new time or place.') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($event->moduleEnabled('messages'))
                    <a href="{{ route('events.messages.index', $event) }}" class="btn btn-sm btn-outline-dark"><i class="fi fi-rr-paper-plane me-1" aria-hidden="true"></i>{{ __('Go to messages') }}</a>
                @endif
                <form method="POST" action="{{ route('events.schedule-notice.dismiss', $event) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-warning"><i class="fi fi-rr-cross me-1" aria-hidden="true"></i>{{ __('Dismiss') }}</button>
                </form>
            </div>
        </div>
    @endif

    <section id="overview" class="mb-4">
        <div class="card">
            <div class="card-body">
                <p class="mb-0">
                    <span class="badge text-bg-secondary">{{ $event->status->label() }}</span>
                    @if ($event->isOngoing())
                        <span class="badge text-bg-success">{{ __('Ongoing') }}</span>
                    @endif
                    @if ($event->isCompletedDerived())
                        <span class="badge text-bg-dark">{{ __('Completed') }}</span>
                    @endif
                    @if ($event->payment_status)
                        <span class="badge text-bg-light text-dark border">{{ $event->payment_status->label() }}</span>
                    @endif
                    @if ($event->package)
                        <span class="badge text-bg-primary">{{ $event->package->name }}</span>
                    @endif
                </p>
                @if ($event->cover_path)
                    <img src="{{ asset('storage/'.$event->cover_path) }}" alt="" class="img-fluid rounded mt-3" style="max-height: 12rem; object-fit: cover; width: 100%;">
                @endif
                @if ($event->description)
                    <p class="mt-3 mb-0 text-body">{{ $event->description }}</p>
                @endif

                <div class="row g-3 {{ ($event->cover_path || $event->description) ? 'mt-3' : 'mt-1' }}">
                    @foreach ([
                        [__('Guests'), $event->guests_count, 'bg-primary', 'fi-sr-users'],
                        [__('Attending seats'), $headcount, 'bg-success', 'fi-sr-user-add'],
                        [__('Checked in'), $event->checked_in_count, 'bg-warning', 'fi-sr-check-circle'],
                        [__('Balance'), 'TZS '.number_format($income - $expense), 'bg-info', 'fi-sr-coins'],
                    ] as [$label, $value, $tone, $icon])
                        <div class="col-6 col-lg-3">
                            <div class="card {{ $tone }} bg-opacity-05 shadow-none border-0 h-100">
                                <div class="card-body">
                                    <div class="avatar avatar-sm {{ $tone }} rounded-circle text-white mb-3">
                                        <i class="fi {{ $icon }}"></i>
                                    </div>
                                    <h3 class="mb-1">{{ $value }}</h3>
                                    <h6 class="mb-0">{{ $label }}</h6>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <div class="emca-filter-pills mb-4" role="navigation" aria-label="{{ __('Event modules') }}">
        @foreach ($modulePills as $id => $label)
            @if ($id === 'guests')
                <a href="{{ route('events.guests.index', $event) }}">{{ $label }}</a>
            @elseif ($id === 'check-in')
                <a href="{{ route('events.door', $event) }}">{{ $label }}</a>
            @elseif ($id === 'messages')
                <a href="{{ route('events.messages.index', $event) }}">{{ $label }}</a>
            @elseif ($id === 'settings')
                <a href="{{ route('events.settings', $event) }}">{{ $label }}</a>
            @elseif ($id === 'analytics')
                <a href="{{ route('events.analytics', $event) }}">{{ $label }}</a>
            @elseif ($id === 'committees')
                <a href="{{ route('events.committees.index', $event) }}">{{ $label }}</a>
            @elseif ($id === 'pledges')
                <a href="{{ route('events.pledges.index', $event) }}">{{ $label }}</a>
            @elseif ($id === 'budget')
                <a href="{{ route('events.budget.index', $event) }}">{{ $label }}</a>
            @elseif ($id === 'tasks')
                <a href="{{ route('events.tasks.index', $event) }}">{{ $label }}</a>
            @elseif ($id === 'vendors')
                <a href="{{ route('events.vendors.index', $event) }}">{{ $label }}</a>
            @else
                <a href="#overview" class="active" aria-current="page">{{ $label }}</a>
            @endif
        @endforeach
    </div>

    {{-- Card ~1/3 width; beside it module boxes same width as the bottom grid (each ~col-4). --}}
    <div class="row g-3 mb-4 align-items-start">
        <div class="col-12 col-lg-4">
            <x-invitation-card
                :design="$event->cardDesign()"
                :kicker="$event->cardKicker()"
                :title="$event->title"
                :hosts="$event->cardHostsLabel()"
                :invite-line="$event->invite_line"
                :guest-title-line="$event->guest_title_line"
                :headline="$event->cardHeadline()"
                :when="$when"
                :venue="$event->venue"
                :message="$event->cardMessage()"
                :closing-line="$event->closing_line"
                :contact-line="$event->contact_line"
                :hosted-by="$event->cardHostedBy()"
                :dress-code="$event->dress_code"
                :dress-code-colors="$event->dress_code_colors ?? []"
                :lines="$event->weddingCardLines()"
                compact
            />
            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="{{ route('events.design.edit', $event) }}" class="btn btn-primary waves-effect waves-light">
                    <i class="fi fi-rr-palette me-1"></i> {{ __('Edit invitation') }}
                </a>
            </div>
        </div>
        <div class="col-12 col-lg-8">
            <div class="row g-3">
                @if ($event->moduleEnabled('check_in'))
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <h2 class="h5 mb-1">{{ __('Door') }}</h2>
                                <p class="mb-3 text-body flex-grow-1">{{ __('Check guests in with the card number or QR on the Door page.') }}</p>
                                <p class="mb-3 small text-body-secondary">{{ __('Checked in') }}: {{ $event->checked_in_count }}</p>
                                <a href="{{ route('events.door', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-qrcode me-1" aria-hidden="true"></i>{{ __('Open door') }}</a>
                            </div>
                        </div>
                    </div>
                @endif
                @if ($event->moduleEnabled('messages'))
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-body d-flex flex-column">
                                <h2 class="h5 mb-1">{{ __('Messages') }}</h2>
                                <p class="mb-3 text-body flex-grow-1">{{ __('Prepare invitations, reminders and thank-yous on the Messages page.') }}</p>
                                <a href="{{ route('events.messages.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-paper-plane me-1" aria-hidden="true"></i>{{ __('Open messages') }}</a>
                            </div>
                        </div>
                    </div>
                @endif
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Guests') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Add guests, import a CSV, share the signup link, and manage groups on the Guests page.') }}</p>
                            <p class="mb-3 small text-body-secondary">{{ __('Waiting :pending, attending :attending, declined :declined', ['pending' => $event->pending_count, 'attending' => $event->attending_count, 'declined' => $event->declined_count]) }}</p>
                            <a href="{{ route('events.guests.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-users me-1" aria-hidden="true"></i>{{ __('Open guests') }} <span class="badge text-bg-light text-dark ms-1">{{ $event->guests_count }}</span></a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Settings') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Visibility, RSVP rules, cancel or archive this event.') }}</p>
                            <a href="{{ route('events.settings', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-settings me-1" aria-hidden="true"></i>{{ __('Open settings') }}</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Analytics') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Open rate, RSVP rate, check-in rate and guest counts.') }}</p>
                            <a href="{{ route('events.analytics', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-chart-histogram me-1" aria-hidden="true"></i>{{ __('Open analytics') }}</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Package and wallet') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Buy or upgrade a package and see allowance left for this event.') }}</p>
                            <a href="{{ route('events.billing', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-wallet me-1" aria-hidden="true"></i>{{ __('Open package') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($event->moduleEnabled('committees') || $event->moduleEnabled('pledges') || $event->moduleEnabled('budget') || $event->moduleEnabled('tasks') || $event->moduleEnabled('vendors'))
        <div class="row g-3 mb-4">
            @if ($event->moduleEnabled('committees'))
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Committees') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Create committees and door link holders on the Committees page.') }}</p>
                            <a href="{{ route('events.committees.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-users-alt me-1" aria-hidden="true"></i>{{ __('Open committees') }}</a>
                        </div>
                    </div>
                </div>
            @endif
            @if ($event->moduleEnabled('pledges'))
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Pledges') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Record pledges and send pledge notes on the Pledges page.') }}</p>
                            <a href="{{ route('events.pledges.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-hand-holding-heart me-1" aria-hidden="true"></i>{{ __('Open pledges') }}</a>
                        </div>
                    </div>
                </div>
            @endif
            @if ($event->moduleEnabled('budget'))
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Budget') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Track income and expenses on the Budget page.') }}</p>
                            <a href="{{ route('events.budget.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-calculator me-1" aria-hidden="true"></i>{{ __('Open budget') }}</a>
                        </div>
                    </div>
                </div>
            @endif
            @if ($event->moduleEnabled('tasks'))
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Tasks') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Plan and update tasks on the Tasks page.') }}</p>
                            <a href="{{ route('events.tasks.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-checkbox me-1" aria-hidden="true"></i>{{ __('Open tasks') }}</a>
                        </div>
                    </div>
                </div>
            @endif
            @if ($event->moduleEnabled('vendors'))
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 mb-1">{{ __('Vendors') }}</h2>
                            <p class="mb-3 text-body flex-grow-1">{{ __('Save vendors and status on the Vendors page.') }}</p>
                            <a href="{{ route('events.vendors.index', $event) }}" class="btn btn-primary waves-effect waves-light align-self-start"><i class="fi fi-rr-shop me-1" aria-hidden="true"></i>{{ __('Open vendors') }}</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif
@endsection
