{{-- Package and wallet module. --}}
@php
    $control = $control ?? 'form-select';
@endphp
    <section id="billing" class="card mt-4">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <h2 class="card-title mb-0">{{ __('Package and wallet') }}</h2>
            @unless (auth()->user()->isLead())
                <a href="{{ route('wallet.index') }}" class="btn btn-sm btn-outline-light btn-shadow">
                    <i class="fi fi-rr-wallet me-1"></i> TZS {{ number_format($billing['balance']) }}
                </a>
            @endunless
        </div>
        <div class="card-body">
            <div class="row g-3 align-items-stretch">
                <div class="col-lg-5">
                    @if ($event->hasPackage())
                        <div class="border rounded-3 p-3 h-100">
                            <span class="badge bg-primary mb-2">{{ $event->package?->name ?? __('Package') }}</span>
                            <p class="text-body text-sm mb-3">{{ __('Up to :count guests. Spent on this event so far: TZS :amount.', ['count' => number_format($event->package_guest_limit), 'amount' => number_format($billing['spent'])]) }}</p>
                            <ul class="list-unstyled d-grid gap-2 mb-0">
                                @foreach (\App\MessagePurpose::cases() as $purposeCase)
                                    @continue(! $purposeCase->isEventMessage())
                                    <li class="d-flex justify-content-between">
                                        <span>{{ $purposeCase->label() }}</span>
                                        <strong>{{ __(':count left', ['count' => number_format($billing['allowance'][$purposeCase->value])]) }}</strong>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <div class="border rounded-3 p-3 h-100">
                            <strong class="d-block mb-1">{{ __('Pay as you go') }}</strong>
                            <p class="text-body text-sm mb-0">{{ __('Each message is paid from your wallet. A package is cheaper when you invite many guests.') }}</p>
                        </div>
                    @endif
                </div>
                <div class="col-lg-7">
                    @if (auth()->user()->isLead())
                        @include('partials.trial-lock')
                    @elseif ($billing['upgrades']->isNotEmpty())
                        <form method="POST" action="{{ route('events.package.store', $event) }}" class="border rounded-3 p-3 h-100" data-emca-confirm="{{ __('Pay for this package from your wallet?') }}">
                            @csrf
                            <label class="form-label fw-semibold" for="event-package">{{ $event->hasPackage() ? __('Upgrade package') : __('Buy a package for this event') }}</label>
                            <select class="{{ $control }} mb-2" id="event-package" name="package_id" required>
                                @foreach ($billing['upgrades'] as $packageOption)
                                    <option value="{{ $packageOption->id }}">
                                        {{ $packageOption->name }} · {{ __(':count guests', ['count' => number_format($packageOption->guest_limit)]) }} · TZS {{ number_format($packageOption->price - ($event->hasPackage() ? $event->package_price_paid : 0)) }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <x-button>{{ __('Pay from wallet') }}</x-button>
                                <a href="{{ route('packages.index', ['event' => $event]) }}" class="text-body text-sm">{{ __('Compare packages') }}</a>
                            </div>
                        </form>
                    @else
                        <div class="border rounded-3 p-3 h-100 text-body text-sm">{{ __('This event has the biggest package available.') }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>

