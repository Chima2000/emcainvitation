@php
    $clockTimezone = config('app.timezone', 'Africa/Dar_es_Salaam');
    $clockLocale = str_replace('_', '-', app()->getLocale());
    $clockNow = now($clockTimezone);
@endphp
<div class="emca-header-clock px-lg-2 px-1 d-none d-md-flex align-items-center flex-shrink-0" title="{{ __('Current date and time') }}">
    <time
        class="emca-header-clock__value text-dark small text-nowrap fw-semibold"
        datetime="{{ $clockNow->toIso8601String() }}"
        data-emca-clock
        data-timezone="{{ $clockTimezone }}"
        data-locale="{{ $clockLocale }}"
    >
        <span class="d-none d-lg-inline text-body-secondary fw-normal" data-emca-clock-date>{{ $clockNow->translatedFormat('D, j M Y') }}</span>
        <span class="d-none d-lg-inline text-body-secondary mx-1 fw-normal" aria-hidden="true">·</span>
        <span data-emca-clock-time>{{ $clockNow->format('H:i:s') }}</span>
    </time>
</div>
