@props([
    'href',
    'label' => null,
    'hint' => null,
])

@php
    $label ??= __('Back to overview');
@endphp

<a
    href="{{ $href }}"
    {{ $attributes->class(['btn btn-light waves-effect waves-light']) }}
    @if ($hint) title="{{ $hint }}" @endif
>
    <i class="fi fi-rr-arrow-small-left me-1" aria-hidden="true"></i>{{ $label }}
</a>
