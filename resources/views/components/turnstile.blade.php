@props([
    'action' => null,
])

@php
    $siteKey = app(\App\Support\CloudflareTurnstile::class)->siteKey();
@endphp

@if ($siteKey)
    <div {{ $attributes->class(['mb-4']) }}>
        <div
            class="cf-turnstile"
            data-sitekey="{{ $siteKey }}"
            data-theme="light"
            @if ($action) data-action="{{ $action }}" @endif
        ></div>
        @error('cf-turnstile-response')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    @pushOnce('scripts')
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endpushOnce
@endif
