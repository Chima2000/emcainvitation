@php
    $staff = $staff ?? null;
    $trialLocked = $trialLocked ?? false;
    $arrived = $arrived ?? session('door_guest');
    $tz = $event->scheduleTimezone();
    $checkedInCount = (int) ($event->checked_in_count ?? $recentCheckIns->count());
    $attendingCount = (int) ($event->attending_count ?? 0);
    $guestTotal = (int) ($event->guests_count ?? 0);
    $checkInResult = session('check_in');
    $doorMessage = session('door_message');
    $when = $event->starts_at
        ? $event->starts_at->timezone($tz)->translatedFormat('j M Y · g:i A')
        : null;
@endphp

<div class="card emca-door-checkin" data-door-card data-door-checking="{{ __('Checking the card…') }}">
    <div class="card-header d-flex flex-wrap align-items-start justify-content-between gap-2">
        <div class="min-w-0">
            <h2 class="h6 mb-1">{{ $event->title }}</h2>
            <p class="mb-0 small text-body">
                @if ($staff)
                    {{ __(':name is welcoming guests tonight.', ['name' => $staff->name]) }}
                @else
                    {{ __('Welcome guests with one scan. Each invitation card works once.') }}
                @endif
                @if ($when)
                    <span class="text-body-secondary">· {{ $when }}</span>
                @endif
            </p>
        </div>
        <button type="button" class="btn btn-sm btn-light" data-door-refresh>
            <i class="fi fi-rr-refresh me-1" aria-hidden="true"></i>{{ __('Refresh') }}
        </button>
    </div>

    <div class="card-body">
        @if ($checkInResult === 'verified')
            <div
                class="alert alert-success emca-door-result emca-door-result--verified"
                role="status"
                data-door-result="verified"
                data-door-message="{{ $doorMessage }}"
            >
                <div class="d-flex gap-2 align-items-start">
                    <i class="fi fi-rr-check mt-1" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <strong class="d-block">{{ __('Welcome in') }}</strong>
                        <span>{{ $doorMessage }}</span>
                        @if (is_array($arrived))
                            <div class="small mt-1">
                                {{ __('Party size :count', ['count' => $arrived['party_size']]) }}
                                @if (filled($arrived['table_name'] ?? null))
                                    · {{ __('Table') }} {{ $arrived['table_name'] }}
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @elseif ($checkInResult === 'denied')
            <div
                class="alert alert-danger emca-door-result emca-door-result--denied"
                role="alert"
                data-door-result="denied"
                data-door-message="{{ $doorMessage }}"
            >
                <div class="d-flex gap-2 align-items-start">
                    <i class="fi fi-rr-cross mt-1" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <strong class="d-block">{{ __('Hold at the door') }}</strong>
                        <span>{{ $doorMessage }}</span>
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-3 mb-3" role="group" aria-label="{{ __('Door totals') }}">
            <div class="col-4">
                <div class="card bg-primary bg-opacity-05 shadow-none border-0 h-100">
                    <div class="card-body py-3">
                        <h3 class="mb-0 h4">{{ number_format($checkedInCount) }}</h3>
                        <p class="mb-0 small">{{ __('Checked in') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="card bg-success bg-opacity-05 shadow-none border-0 h-100">
                    <div class="card-body py-3">
                        <h3 class="mb-0 h4">{{ number_format($attendingCount) }}</h3>
                        <p class="mb-0 small">{{ __('Attending') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="card bg-secondary bg-opacity-05 shadow-none border-0 h-100">
                    <div class="card-body py-3">
                        <h3 class="mb-0 h4">{{ number_format($guestTotal) }}</h3>
                        <p class="mb-0 small">{{ __('On the list') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                @if ($trialLocked)
                    @include('partials.trial-lock')
                @else
                    <form method="POST" action="{{ $formAction }}">
                        @csrf
                        @include('events.partials.check-in-scanner')
                    </form>
                @endif
            </div>

            <div class="col-lg-5">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h3 class="h6 mb-0">{{ __('Recent arrivals') }}</h3>
                    <span class="small text-body-secondary">{{ number_format($recentCheckIns->count()) }}</span>
                </div>
                <p class="small text-body mb-3">{{ __('Ask for the invitation card or QR.') }} {{ __('Scan, or type the card number.') }} {{ __('Admit only when the screen says welcome.') }}</p>

                @if ($recentCheckIns->isEmpty())
                    <p class="mb-0 text-body">{{ __('The first welcome of the night will appear here.') }}</p>
                @else
                    <ul class="list-unstyled mb-0 emca-door-arrival-list" data-door-arrival-list>
                        @foreach ($recentCheckIns as $checkIn)
                            <li class="emca-door-arrival border-bottom py-2" data-door-arrival @if ($loop->index >= 5) hidden @endif>
                                <div class="d-flex justify-content-between gap-2">
                                    <div class="min-w-0">
                                        <strong class="d-block">{{ $checkIn->name }}</strong>
                                        <div class="small text-body-secondary">
                                            <span class="font-monospace">{{ $checkIn->serial }}</span>
                                            @if (isset($checkIn->party_size) && (int) $checkIn->party_size > 1)
                                                <span>· {{ __('Party size :count', ['count' => $checkIn->party_size]) }}</span>
                                            @endif
                                            @if (filled($checkIn->table_name ?? null))
                                                <span>· {{ __('Table') }} {{ $checkIn->table_name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <time class="small text-body-secondary text-nowrap" datetime="{{ $checkIn->checked_in_at?->toIso8601String() }}">
                                        {{ $checkIn->checked_in_at?->timezone($tz)->translatedFormat('g:i A') }}
                                    </time>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($recentCheckIns->count() > 5)
                        <div class="d-flex justify-content-end gap-2 mt-3" data-door-arrival-pager>
                            <button type="button" class="btn btn-sm btn-light" data-door-arrival-prev hidden>
                                <i class="fi fi-rr-angle-left me-1" aria-hidden="true"></i>{{ __('Previous') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-light" data-door-arrival-next>
                                {{ __('Next') }}<i class="fi fi-rr-angle-right ms-1" aria-hidden="true"></i>
                            </button>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
