@extends('layouts.marketing')

@section('title', __('Join :title', ['title' => $event->title]))

@section('content')
    <section class="container py-5" style="max-width: 36rem;">
        <h1 class="h3 mb-2">{{ $event->title }}</h1>
        <p class="text-body mb-4">
            {{ $event->hostsLabel() }}
            · {{ $event->event_date->timezone(config('app.timezone'))->translatedFormat('l, j F Y, g:i A') }}
            · {{ $event->venue }}
        </p>

        @if (session('status'))
            <div class="alert alert-success" role="status" data-emca-swal data-emca-swal-icon="success">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('events.register.store', $event->registration_token) }}" class="card border-0 shadow-sm">
            @csrf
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

                @if ($acceptsPledges)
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
    </section>
@endsection
