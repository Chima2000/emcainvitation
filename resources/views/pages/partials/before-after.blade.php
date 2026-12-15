{{-- Marketing only: printed card vs phone invitation. --}}
@php
    $beforeSrc = $beforeSrc ?? asset('images/home/about-1.jpg');
    $afterSrc = $afterSrc ?? asset('images/home/about-2.jpg');
    $beforeAlt = $beforeAlt ?? __('Printed and written invitation cards on a table');
    $afterAlt = $afterAlt ?? __('A guest showing her invitation on a phone');
@endphp
<figure class="emca-compare wow fadeInUp" data-wow-delay="200ms" data-emca-compare>
    <div class="emca-compare__stage" data-emca-compare-stage>
        <img class="emca-compare__img emca-compare__img--before" src="{{ $beforeSrc }}" alt="{{ $beforeAlt }}" width="720" height="900" decoding="async">
        <div class="emca-compare__after" data-emca-compare-after style="--emca-compare: 52%;">
            <img class="emca-compare__img emca-compare__img--after" src="{{ $afterSrc }}" alt="{{ $afterAlt }}" width="720" height="900" decoding="async">
        </div>
        <div class="emca-compare__handle" data-emca-compare-handle style="left: 52%;" aria-hidden="true">
            <span class="emca-compare__grip"><i class="fa-light fa-arrows-left-right"></i></span>
        </div>
        <span class="emca-compare__label emca-compare__label--before">{{ __('Printed') }}</span>
        <span class="emca-compare__label emca-compare__label--after">{{ __('On the phone') }}</span>
    </div>
    <label class="visually-hidden" for="emca-compare-range">{{ __('Compare printed card and phone invitation') }}</label>
    <input
        id="emca-compare-range"
        class="emca-compare__range"
        type="range"
        min="8"
        max="92"
        value="52"
        data-emca-compare-range
    >
    <figcaption class="emca-compare__caption">{{ __('Drag to compare a printed card with a private link on the phone.') }}</figcaption>
</figure>
