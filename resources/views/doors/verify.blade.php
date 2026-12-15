@extends('layouts.door')

@section('title', __('Verify door access'))

@section('content')
    <div class="card emca-door-checkin">
        <div class="card-header">
            <h2 class="h6 mb-1">{{ $event->title }}</h2>
            <p class="mb-0 small text-body">{{ __(':name is at the door', ['name' => $staff->name]) }}</p>
        </div>
        <div class="card-body">
            @if (session('status'))
                <div class="alert alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (! $hasPhone)
                <div class="alert alert-danger" role="status">
                    {{ __('This door link has no phone number. Ask the host to add one on the guest list, then send a new door link.') }}
                </div>
            @else
                <p class="text-body mb-3">
                    {{ __('For security, confirm with an SMS code sent to :phone before checking guests in.', ['phone' => $maskedPhone]) }}
                </p>

                <form method="POST" action="{{ route('doors.otp.send', $staff->door_token) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-secondary w-100 emca-door-otp-send">
                        <i class="fi fi-rr-paper-plane me-1" aria-hidden="true"></i>{{ __('Send SMS code') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('doors.otp.verify', $staff->door_token) }}" class="emca-door-otp-form" data-otp-auto-submit>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="code">{{ __('SMS code') }}</label>
                        <input
                            type="text"
                            class="form-control text-center fs-4 fw-semibold emca-door-otp-input @error('code') is-invalid @enderror"
                            id="code"
                            name="code"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9 ]{6,7}"
                            maxlength="7"
                            placeholder="000000"
                            required
                            autofocus
                            data-otp-input
                            value="{{ old('code') }}"
                        >
                        @error('code')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <p class="form-text mb-0">{{ __('The code expires in :minutes minutes.', ['minutes' => $minutes]) }}</p>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fi fi-rr-check me-1" aria-hidden="true"></i>{{ __('Verify and open door') }}
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
