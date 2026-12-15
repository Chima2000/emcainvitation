@props([
    'methods' => \App\PaymentMethod::cases(),
    'selected' => 'mpesa',
    'error' => null,
])

<div class="row g-3 mb-4" data-payment-methods>
    @foreach ($methods as $methodOption)
        <div class="col-sm-6">
            <label
                class="emca-method-option h-100"
                style="--emca-method-logo: url('{{ $methodOption->logo() }}'); --emca-method-tint: {{ $methodOption->brandTint() }}; --emca-method-accent: {{ $methodOption->brandAccent() }};"
            >
                <input class="form-check-input emca-method-option__radio" type="radio" name="method" value="{{ $methodOption->value }}" @checked($selected === $methodOption->value) required>
                <span class="emca-method-option__body">
                    <span class="d-block fw-semibold">{{ $methodOption->label() }}</span>
                    <small class="d-block text-break">{{ $methodOption->payTo() ?? __('Ask EmCa support for the account details.') }}</small>
                </span>
            </label>
        </div>
    @endforeach
    @if ($error)
        <div class="col-12"><div class="invalid-feedback d-block">{{ $error }}</div></div>
    @endif
</div>
