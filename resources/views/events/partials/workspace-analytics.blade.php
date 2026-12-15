{{-- Analytics module: charts (dashboard stack) + compact extras. --}}
@php
    $guestsIndex = route('events.guests.index', $event);
    $attendingUrl = route('events.guests.index', ['event' => $event, 'rsvp' => \App\RsvpStatus::Attending->value]);
    $pendingUrl = route('events.guests.index', ['event' => $event, 'rsvp' => \App\RsvpStatus::Pending->value]);
    $declinedUrl = route('events.guests.index', ['event' => $event, 'rsvp' => \App\RsvpStatus::Declined->value]);
    $vipUrl = route('events.guests.index', ['event' => $event, 'vip' => 1]);
    $capacity = $analytics->capacityLabel();
    $rsvpLegend = [
        ['label' => \App\RsvpStatus::Attending->label(), 'total' => $analytics->attending, 'href' => $attendingUrl],
        ['label' => \App\RsvpStatus::Declined->label(), 'total' => $analytics->declined, 'href' => $declinedUrl],
        ['label' => \App\RsvpStatus::Pending->label(), 'total' => $analytics->pending, 'href' => $pendingUrl],
    ];
@endphp
<section id="analytics" class="mt-1 mb-5">
    @if ($analytics->isEmpty())
        <div class="card">
            <div class="card-header">
                <h2 class="h6 mb-0">{{ __('Snapshot') }}</h2>
            </div>
            <div class="card-body">
                <p class="text-body">{{ __('No guests yet. Add guests or share the signup link to see RSVP and open rates here.') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary" href="{{ route('events.guests.index', ['event' => $event, 'modal' => 'add']) }}">
                        <i class="fi fi-rr-user-add me-1" aria-hidden="true"></i>{{ __('Add guest') }}
                    </a>
                    <a class="btn btn-outline-secondary" href="{{ $guestsIndex }}">
                        <i class="fi fi-rr-users me-1" aria-hidden="true"></i>{{ __('Open guests') }}
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="row g-3 mb-3">
            <div class="col-lg-{{ $analytics->capacityPercent() !== null ? '4' : '6' }}">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                        <h2 class="h6 card-title mb-0">{{ __('Guest replies') }}</h2>
                        <span class="badge bg-primary-subtle text-primary">{{ __(':percent% replied', ['percent' => $analytics->rsvpRate]) }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-sm-6">
                                <div class="maxw-250px ratio ratio-1x1 mx-auto">
                                    <canvas data-emca-chart="replies" data-emca-kind="doughnut" data-emca-style="thin"></canvas>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="d-grid gap-3 mt-3 mt-sm-0">
                                    @foreach ($rsvpLegend as $status)
                                        <a href="{{ $status['href'] }}" class="d-flex gap-1 align-items-center mx-1 text-decoration-none text-body">
                                            <i class="fa fa-circle text-2xs me-1" data-emca-swatch="{{ $loop->index }}"></i>
                                            <strong class="text-dark fw-semibold">{{ $analytics->invited === 0 ? 0 : round($status['total'] / $analytics->invited * 100) }}%</strong>
                                            {{ $status['label'] }}
                                            <span class="ms-auto text-body">{{ number_format($status['total']) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-{{ $analytics->capacityPercent() !== null ? '4' : '6' }}">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                        <h2 class="h6 card-title mb-0">{{ __('Door check-in') }}</h2>
                        <span class="badge bg-light text-dark border">{{ $analytics->checkInRate }}%</span>
                    </div>
                    <div class="card-body pb-0">
                        <div data-emca-chart="checkIn" data-emca-kind="gauge" class="emca-gauge"></div>
                        <p class="text-center mb-0">{{ __(':checked of :total attending guests are checked in.', ['checked' => number_format($analytics->checkedIn), 'total' => number_format($analytics->attending)]) }}</p>
                    </div>
                    <div class="card-footer border-0">
                        <a href="{{ $attendingUrl }}" class="btn btn-sm btn-outline-primary w-100">
                            <i class="fi fi-rr-users me-1" aria-hidden="true"></i>{{ __('Open attending') }}
                        </a>
                    </div>
                </div>
            </div>

            @if ($analytics->capacityPercent() !== null)
                <div class="col-lg-4">
                    <div class="card h-100">
                        <div class="card-header d-flex align-items-center justify-content-between border-0 pb-0">
                            <h2 class="h6 card-title mb-0">{{ __('Capacity') }}</h2>
                            <span class="badge bg-light text-dark border">{{ $capacity }}</span>
                        </div>
                        <div class="card-body pb-0">
                            <div data-emca-chart="capacity" data-emca-kind="gauge" class="emca-gauge"></div>
                            <p class="text-center mb-0">{{ __(':seats of :max seats are booked by attending guests.', ['seats' => number_format($analytics->headcount), 'max' => number_format($analytics->maxAttendance)]) }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="h6 mb-0">{{ __('Guest funnel') }}</h2>
                <span class="badge bg-light text-dark border">{{ __('Open rate') }}: {{ $analytics->openRate }}%</span>
            </div>
            <div class="card-body py-2">
                <div data-emca-chart="funnel" data-emca-kind="bar" data-emca-style="compact"></div>
            </div>
        </div>

        @if ($analytics->vip > 0 || $analytics->mealsAnswered !== null)
            <div class="card">
                <div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    @if ($analytics->vip > 0)
                        <a href="{{ $vipUrl }}" class="text-decoration-none text-body">
                            <strong>{{ number_format($analytics->vip) }}</strong>
                            <span class="text-body-secondary">{{ __('VIP') }}</span>
                        </a>
                    @endif
                    @if ($analytics->mealsAnswered !== null)
                        <a href="{{ $guestsIndex }}" class="text-decoration-none text-body">
                            <strong>{{ number_format($analytics->mealsAnswered) }}</strong>
                            <span class="text-body-secondary">{{ __('Meal replies') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <script type="application/json" id="emca-dashboard-data">@json($analytics->chart())</script>
    @endif
</section>
