@extends('layouts.auth')

@section('title', __('Pay to create your account').' | '.config('app.name'))
@section('heading', __('Pay to create your account'))
@section('subheading', __('Choose a hosting plan and send payment. Your account is created when we receive the payment details.'))

@section('content')
    @php($paymentErrors = $errors->getBag('subscriptionPayment'))

    @if ($plans->isEmpty())
        <div class="alert alert-warning mb-0">{{ __('Subscriptions are not open yet. Please contact EmCa support.') }}</div>
    @else
        <form method="POST" action="{{ route('register.subscription.payment') }}" data-subscription-form>
            @csrf
            <div class="mb-4">
                <p class="fw-semibold mb-2">{{ __('1. Choose a period') }}</p>
                <div class="row g-2">
                    @foreach ($plans as $plan)
                        <div class="col-12">
                            <label class="d-block border rounded-3 p-3 emca-plan-option">
                                <span class="d-flex justify-content-between align-items-start gap-2">
                                    <span>
                                        <span class="d-block fw-semibold">{{ $plan->period->label() }}</span>
                                        <small class="text-body">{{ __('Until :date', ['date' => $plan->period->endsAfter(now())->timezone(config('app.timezone'))->translatedFormat('j M Y')]) }}</small>
                                    </span>
                                    <input class="form-check-input" type="radio" name="period" value="{{ $plan->period->value }}" data-price="{{ $plan->price }}" @checked($selectedPeriod === $plan->period->value) required>
                                </span>
                                <span class="d-block emca-plan-price mt-2">TZS {{ number_format($plan->price) }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('period')
                    <div class="invalid-feedback d-block mt-2">{{ $message }}</div>
                @enderror
                @if ($paymentErrors->has('period'))
                    <div class="invalid-feedback d-block mt-2">{{ $paymentErrors->first('period') }}</div>
                @endif
            </div>

            <div class="mb-4">
                <p class="fw-semibold mb-1">{{ __('2. Pay with mobile money or bank') }}</p>
                <p class="form-text mb-3">{{ __('Send exactly TZS') }} <strong data-selected-price></strong>, {{ __('then enter the transaction code.') }}</p>
                <x-payment-method-options :methods="$methods" :selected="old('method', 'mpesa')" :error="$paymentErrors->first('method') ?: null" />
                <div class="mb-3">
                    <label class="form-label" for="signup-subscription-reference">{{ __('Transaction code') }}</label>
                    <input type="text" class="form-control text-uppercase @if ($paymentErrors->has('reference')) is-invalid @endif" id="signup-subscription-reference" name="reference" value="{{ old('reference') }}" maxlength="64" placeholder="{{ __('For example: QK71ABC2XY') }}" autocomplete="off" required>
                    @if ($paymentErrors->has('reference'))
                        <div class="invalid-feedback">{{ $paymentErrors->first('reference') }}</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label" for="signup-subscription-payer-phone">{{ __('Number you paid from (optional)') }}</label>
                    <input type="tel" class="form-control @if ($paymentErrors->has('payer_phone')) is-invalid @endif" id="signup-subscription-payer-phone" name="payer_phone" value="{{ old('payer_phone', $localPhone) }}" maxlength="32">
                    @if ($paymentErrors->has('payer_phone'))
                        <div class="invalid-feedback">{{ $paymentErrors->first('payer_phone') }}</div>
                    @endif
                </div>
            </div>

            <button type="submit" class="btn btn-primary waves-effect waves-light w-100">
                {{ __('Send payment and create account') }}
            </button>
            <p class="form-text text-center mt-3 mb-0">
                <a href="{{ route('register.profile') }}">{{ __('Back to location') }}</a>
            </p>
        </form>
    @endif
@endsection

