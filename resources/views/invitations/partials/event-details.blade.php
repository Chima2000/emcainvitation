{{-- Guest-facing event details: countdown, when, about, where, dress. --}}
@php
    $tz = $event->scheduleTimezone();
    $starts = $event->scheduleMoment();
    $ends = $event->ends_at;
    $countdownTarget = $starts?->copy()->utc()->toIso8601String();
    $dressColors = collect($event->dress_code_colors ?? [])->filter()->values();
    $scheduleLines = collect($event->weddingCardLines() ?? [])->filter();
@endphp
<div class="jp-event" data-jp-event>
    @if ($countdownTarget)
        <div
            class="jp-event-countdown emca-panel mb-20"
            data-jp-countdown
            data-target="{{ $countdownTarget }}"
            data-label-now="{{ __('Happening now') }}"
            data-label-done="{{ __('This event has ended') }}"
            aria-live="polite"
        >
            <p class="jp-event-kicker mb-2">{{ __('Countdown') }}</p>
            <div class="jp-event-countdown-grid" data-jp-countdown-grid>
                <div><span data-jp-days>0</span><small>{{ __('Days') }}</small></div>
                <div><span data-jp-hours>0</span><small>{{ __('Hours') }}</small></div>
                <div><span data-jp-mins>0</span><small>{{ __('Minutes') }}</small></div>
                <div><span data-jp-secs>0</span><small>{{ __('Seconds') }}</small></div>
            </div>
            <p class="mb-0 mt-2 d-none" data-jp-countdown-status></p>
        </div>
    @endif

    <div class="emca-panel mb-20" data-jp-schedule>
        <p class="jp-event-kicker mb-2">{{ __('When') }}</p>
        @if ($starts)
            <p class="mb-0 fw-semibold">{{ $event->formatSchedule($starts) }}</p>
            <p class="small text-body mb-0">{{ $tz }}</p>
        @endif
        @if ($ends)
            <p class="mb-0 mt-2">{{ __('Ends :when', ['when' => $event->formatSchedule($ends)]) }}</p>
        @endif
        @foreach ($scheduleLines as $line)
            <p class="mb-0 mt-2">{{ $line }}</p>
        @endforeach
    </div>

    @if (filled($event->description))
        <div class="emca-panel mb-20" data-jp-about>
            <p class="jp-event-kicker mb-2">{{ __('About this event') }}</p>
            <p class="mb-0" style="white-space: pre-wrap;">{{ $event->description }}</p>
        </div>
    @endif

    @if (filled($event->venue) || filled($event->address) || $event->mapsLink())
        <div class="emca-panel mb-20" data-jp-where>
            <p class="jp-event-kicker mb-2">{{ __('Where') }}</p>
            @if (filled($event->venue))
                <p class="mb-0 fw-semibold">{{ $event->venue }}</p>
            @endif
            @if (filled($event->address))
                <p class="mb-0 mt-1">{{ $event->address }}</p>
            @endif
            @if ($event->mapsLink())
                <p class="mt-2 mb-0" data-guest-map>
                    <a href="{{ $event->mapsLink() }}" target="_blank" rel="noopener noreferrer">
                        <i class="fa-light fa-location-dot" aria-hidden="true"></i>
                        {{ __('Get directions') }}
                    </a>
                </p>
            @endif
        </div>
    @endif

    @if (filled($event->dress_code) || $dressColors->isNotEmpty())
        <div class="emca-panel mb-20" data-jp-dress>
            <p class="jp-event-kicker mb-2">{{ __('What to wear') }}</p>
            @if (filled($event->dress_code))
                <p class="mb-0">{{ $event->dress_code }}</p>
            @endif
            @if ($dressColors->isNotEmpty())
                <div class="jp-event-swatches mt-2" aria-label="{{ __('Dress colours') }}">
                    @foreach ($dressColors as $color)
                        @continue(! is_string($color) || preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) !== 1)
                        <span class="jp-event-swatch" style="background-color: {{ $color }}" title="{{ $color }}"></span>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
