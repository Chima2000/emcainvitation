{{-- Language + theme for small screens (top bar shows these from lg up). --}}
<li class="d-lg-none">
    <h6 class="dropdown-header mb-0">{{ __('Language') }}</h6>
</li>
@foreach (config('emca.locales') as $code => $label)
    <li class="d-lg-none">
        <form method="POST" action="{{ route('locale.update', $code) }}" data-emca-native>
            @csrf
            <button class="dropdown-item d-flex align-items-center gap-2" type="submit" @if (app()->getLocale() === $code) aria-current="true" @endif>
                <x-locale-flag :code="$code" />
                <span>{{ $label }}</span>
            </button>
        </form>
    </li>
@endforeach
<li class="d-lg-none">
    <div class="dropdown-divider my-1"></div>
</li>
<li class="d-lg-none">
    <h6 class="dropdown-header mb-0">{{ __('Theme') }}</h6>
</li>
<li class="d-lg-none">
    <button type="button" class="dropdown-item d-flex gap-2 align-items-center active" data-bs-theme-value="light" aria-pressed="true">
        <i class="fi fi-rr-brightness scale-1x" data-theme="light"></i> {{ __('Light') }}
    </button>
</li>
<li class="d-lg-none">
    <button type="button" class="dropdown-item d-flex gap-2 align-items-center" data-bs-theme-value="dark" aria-pressed="false">
        <i class="fi fi-rr-moon scale-1x" data-theme="dark"></i> {{ __('Dark') }}
    </button>
</li>
<li class="d-lg-none">
    <button type="button" class="dropdown-item d-flex gap-2 align-items-center" data-bs-theme-value="auto" aria-pressed="false">
        <i class="fi fi-br-circle-half-stroke scale-1x" data-theme="auto"></i> {{ __('Auto') }}
    </button>
</li>
<li class="d-lg-none">
    <div class="dropdown-divider my-1"></div>
</li>
