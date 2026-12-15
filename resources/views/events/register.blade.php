@extends('layouts.marketing')

@section('title', __('Join :title', ['title' => $event->title]))

@section('content')
    <section class="container py-5" style="max-width: 36rem;">
        <h1 class="h3 mb-2">{{ $event->title }}</h1>
        <p class="text-body mb-4">
            {{ $event->hostsLabel() }}
            · {{ $event->formatSchedule() }}
            · {{ $event->venue }}
        </p>
        @if ($event->mapsLink())
            <p class="mb-4" data-guest-map>
                <a href="{{ $event->mapsLink() }}" target="_blank" rel="noopener noreferrer">
                    <i class="fa-light fa-location-dot" aria-hidden="true"></i>
                    {{ __('Get directions') }}
                </a>
            </p>
        @endif

        @if (session('status'))
            <div class="alert alert-success" role="status" data-emca-swal data-emca-swal-icon="success">{{ session('status') }}</div>
        @endif

        @if ($pledgeGate && $pledgeTiers->isEmpty())
            <div class="alert alert-warning" role="status">
                {{ __('Registration is waiting for the host to publish contribution levels. Please try again later.') }}
            </div>
        @else
            <form method="POST" action="{{ route('events.register.store', $event->registration_token) }}" class="card border-0 shadow-sm position-relative">
                @csrf
                <div class="emca-honeypot" aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden;">
                    <label for="website">{{ __('Website') }}</label>
                    <input type="text" name="website" id="website" value="" tabindex="-1" autocomplete="off">
                </div>
                <div class="card-body">
                    <h2 class="h5 mb-3">{{ __('Your details') }}</h2>
                    <x-field name="name" label="{{ __('Full name') }}">
                        <x-input name="name" value="{{ old('name') }}" required autocomplete="name" />
                    </x-field>
                    <x-field name="phone" label="{{ __('Phone') }}">
                        <x-input name="phone" value="{{ old('phone') }}" autocomplete="tel" />
                    </x-field>
                    <x-field name="email" label="{{ __('Email') }}">
                        <x-input name="email" type="email" value="{{ old('email') }}" autocomplete="email" />
                    </x-field>
                    <x-field name="party_size" label="{{ __('Party size') }}">
                        <x-input name="party_size" type="number" min="1" max="30" value="{{ old('party_size', 1) }}" />
                    </x-field>
                    <x-field name="notes" label="{{ __('Notes for the host') }}">
                        <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                    </x-field>

                    @if ($pledgeGate)
                        <hr class="my-4">
                        <h2 class="h5 mb-3">{{ __('Contribution') }}</h2>
                        <p class="text-body mb-3">{{ __('Choose a level. Your invitation card is issued after the host confirms your payment.') }}</p>
                        <x-field name="pledge_tier_id" label="{{ __('Contribution level') }}">
                            <select id="pledge_tier_id" name="pledge_tier_id" class="form-select" required>
                                <option value="">{{ __('Select a level') }}</option>
                                @foreach ($pledgeTiers as $tier)
                                    <option value="{{ $tier->id }}" @selected((string) old('pledge_tier_id') === (string) $tier->id)>
                                        {{ $tier->label }} · TZS {{ number_format($tier->amount) }}
                                    </option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field name="pledge_notes" label="{{ __('Note (optional)') }}">
                            <textarea id="pledge_notes" name="pledge_notes" rows="2" class="form-control">{{ old('pledge_notes') }}</textarea>
                        </x-field>
                    @elseif ($acceptsPledges)
                        <hr class="my-4">
                        <h2 class="h5 mb-3">{{ __('Optional pledge') }}</h2>
                        <x-field name="pledge_amount" label="{{ __('Amount (TZS)') }}">
                            <x-input name="pledge_amount" type="number" min="0" value="{{ old('pledge_amount') }}" />
                        </x-field>
                        <x-field name="pledge_notes" label="{{ __('Pledge note') }}">
                            <textarea id="pledge_notes" name="pledge_notes" rows="2" class="form-control">{{ old('pledge_notes') }}</textarea>
                        </x-field>
                    @endif

                    <x-button class="mt-2">{{ __('Join this event') }}</x-button>
                </div>
            </form>
        @endif
    </section>
@endsection
