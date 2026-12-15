@extends('layouts.admin')

@section('title', $event->title)
@section('heading', $event->title)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.events.index') }}">{{ __('Events') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $event->title }}</li>
@endsection

@section('content')
    @php
        $responseRate = $event->guests_count > 0 ? (int) round((($event->attending_count + $event->declined_count) / $event->guests_count) * 100) : 0;
        $tz = $timezone;
        $whenLocal = $event->event_date->timezone($tz);
        $paymentBadge = match ($event->payment_status) {
            \App\PaymentStatus::Paid => 'bg-success-subtle text-success',
            \App\PaymentStatus::Pending => 'bg-warning-subtle text-warning',
            \App\PaymentStatus::Failed => 'bg-danger-subtle text-danger',
            \App\PaymentStatus::Refunded => 'bg-dark-subtle text-dark',
            default => 'bg-light text-dark border',
        };
        $rsvpBadge = fn (\App\RsvpStatus $status): string => match ($status) {
            \App\RsvpStatus::Attending => 'bg-success-subtle text-success',
            \App\RsvpStatus::Declined => 'bg-danger-subtle text-danger',
            default => 'bg-warning-subtle text-warning',
        };
    @endphp

    <div class="row mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-dashboard-stat icon="fi-sr-users" tone="dark" :value="number_format($event->guests_count)" :label="__('Guests')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-dashboard-stat icon="fi-sr-user-check" tone="soft" :value="number_format($event->attending_count)" :label="__('Attending')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-dashboard-stat icon="fi-sr-qrcode" tone="grey" :value="number_format($event->checked_in_count)" :label="__('Checked in')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-dashboard-stat icon="fi-sr-paper-plane" tone="soft" :value="number_format($event->messages_count)" :label="__('Messages')" />
        </div>
    </div>

    <div class="emca-filter-pills mb-4" role="group" aria-label="{{ __('Event') }}">
        <a href="#adminEventGuestsModal" data-bs-toggle="modal" data-bs-target="#adminEventGuestsModal" @class(['active' => $openGuestsModal])>
            {{ __('Guest list') }}
            <span class="emca-pill-count">{{ number_format($event->guests_count) }}</span>
        </a>
        <a href="#adminEventMessagesModal" data-bs-toggle="modal" data-bs-target="#adminEventMessagesModal" @class(['active' => $openMessagesModal])>
            {{ __('Latest messages') }}
            <span class="emca-pill-count">{{ number_format($event->messages_count) }}</span>
        </a>
        <a href="#adminEventActivityModal" data-bs-toggle="modal" data-bs-target="#adminEventActivityModal" @class(['active' => $openActivityModal])>
            {{ __('Activity') }}
            <span class="emca-pill-count">{{ number_format($activityCount) }}</span>
        </a>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h6 class="card-title mb-0">{{ __('Event details') }}</h6>
                    <div class="d-flex flex-wrap gap-1">
                        <span @class([
                            'badge',
                            'bg-warning-subtle text-warning' => $event->status === \App\EventStatus::PendingReview,
                            'bg-success-subtle text-success' => $event->status === \App\EventStatus::Published,
                            'bg-light text-dark' => ! in_array($event->status, [\App\EventStatus::PendingReview, \App\EventStatus::Published], true),
                        ])>{{ $event->status->label() }}</span>
                        @if ($event->isOngoing())
                            <span class="badge bg-success-subtle text-success">{{ __('Ongoing') }}</span>
                        @endif
                        @if ($event->isCompletedDerived())
                            <span class="badge bg-dark-subtle text-dark">{{ __('Completed') }}</span>
                        @endif
                        @if ($event->payment_status)
                            <span class="badge {{ $paymentBadge }}">{{ $event->payment_status->label() }}</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <ul class="list-unstyled mb-0 d-grid gap-3">
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-calendar text-primary"></i>
                                    <span>
                                        {{ $whenLocal->translatedFormat('d M Y, H:i') }}
                                        <small class="d-block text-body">{{ $tz }}</small>
                                    </span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-marker text-primary"></i>
                                    <span>{{ $event->venue }}</span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-users-alt text-primary"></i>
                                    <span>{{ $event->type->label() }} · {{ $event->hostsLabel() }}</span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-palette text-primary"></i>
                                    <span>{{ $event->template?->name ?? __('Default design') }}</span>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-unstyled mb-0 d-grid gap-3">
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-apps text-primary"></i>
                                    <span>
                                        @if ($enabledModuleLabels === [])
                                            {{ __('Guests only') }}
                                        @else
                                            <span class="d-flex flex-wrap gap-1">
                                                @foreach ($enabledModuleLabels as $moduleLabel)
                                                    <span class="badge bg-primary-subtle text-primary">{{ $moduleLabel }}</span>
                                                @endforeach
                                            </span>
                                        @endif
                                    </span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-chart-histogram text-primary"></i>
                                    <span class="w-100">
                                        <div class="progress" style="height: 6px;" role="progressbar" aria-valuenow="{{ $responseRate }}" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar bg-primary" style="width: {{ $responseRate }}%"></div>
                                        </div>
                                        <small class="text-body">{{ __(':percent% replied, :pending waiting', ['percent' => $responseRate, 'pending' => $event->pending_count]) }}</small>
                                    </span>
                                </li>
                                <li class="d-flex gap-2">
                                    <i class="fi fi-rr-gift text-primary"></i>
                                    <span>{{ __('Gifts received') }}: TZS {{ number_format($pledged) }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    @if ($event->user)
                        <hr class="my-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar rounded-circle bg-primary text-white flex-shrink-0">{{ mb_strtoupper(mb_substr($event->user->name, 0, 1)) }}</div>
                            <div class="min-w-0 me-auto">
                                <span class="emca-card-label d-block">{{ __('Host account') }}</span>
                                <strong class="d-block text-truncate">{{ $event->user->name }}</strong>
                                <small class="d-block text-body text-truncate">{{ $event->user->localPhone() }} · {{ $event->user->email }}</small>
                            </div>
                            <a href="{{ route('admin.users.show', $event->user) }}" class="btn btn-sm btn-outline-light btn-shadow flex-shrink-0">{{ __('Open') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h6 class="card-title mb-0">{{ __('Billing') }}</h6>
                    <span class="fw-bold">TZS {{ number_format($spent) }}</span>
                </div>
                <div class="card-body">
                    @if ($event->hasPackage())
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="emca-kpi-icon"><i class="fi fi-rr-box-open"></i></span>
                            <div>
                                <strong class="d-block">{{ $event->package?->name ?? __('Package') }}</strong>
                                <small class="text-body">{{ __(':guests guests · bought :date', ['guests' => number_format($event->package_guest_limit), 'date' => $event->package_purchased_at->translatedFormat('d M Y')]) }}</small>
                            </div>
                        </div>
                        <ul class="list-unstyled d-grid gap-1 mb-0 text-sm">
                            @foreach (\App\MessagePurpose::cases() as $purposeCase)
                                @continue(! $purposeCase->isEventMessage())
                                <li class="d-flex justify-content-between"><span>{{ $purposeCase->label() }}</span><span class="text-body">{{ __(':count left', ['count' => number_format($event->packageAllowanceLeft($purposeCase))]) }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-body mb-0">{{ __('Pay as you go. Each message is charged to the host wallet.') }}</p>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('Details') }}</th>
                                <th class="text-end">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($charges as $charge)
                                <tr>
                                    <td class="text-nowrap">{{ $charge->created_at->translatedFormat('d M, H:i') }}</td>
                                    <td>
                                        <span class="d-block">{{ $charge->description }}</span>
                                        <small class="text-body">{{ $charge->type->label() }}</small>
                                    </td>
                                    <td @class(['text-end text-nowrap fw-semibold', 'emca-money-in' => $charge->isCredit(), 'emca-money-out' => ! $charge->isCredit()])>
                                        {{ $charge->isCredit() ? '+' : '−' }}{{ number_format(abs($charge->amount)) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><div class="emca-empty">{{ __('No wallet charges for this event yet.') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('modals')
    @include('admin.events.partials.guests-modal')
    @include('admin.events.partials.messages-modal')
    @include('admin.events.partials.activity-modal')
@endpush
