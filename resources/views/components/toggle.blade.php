@props([
    'name',
    'id' => null,
    'label',
    'checked' => false,
    'value' => '1',
    'description' => null,
    'bag' => 'default',
])

@php($inputId = $id ?? $name)

<div {{ $attributes->class(['form-check', 'form-switch', 'mb-3']) }}>
    <input
        class="form-check-input"
        type="checkbox"
        role="switch"
        id="{{ $inputId }}"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked)
        {{ $attributes->except(['class', 'name', 'id', 'label', 'checked', 'value', 'description', 'bag']) }}
    >
    <label class="form-check-label" for="{{ $inputId }}">
        <span class="d-block">{{ $label }}</span>
        @if ($description)
            <span class="d-block small text-body">{{ $description }}</span>
        @endif
    </label>
    @error($name, $bag)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
