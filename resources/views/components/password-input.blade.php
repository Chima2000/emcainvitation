@props([
    'name',
    'id' => null,
    'strength' => false,
    'bag' => 'default',
])

@php
    $fieldId = $id ?? $name;
@endphp

<div class="jumuika-password" data-password-field>
    <input
        type="password"
        name="{{ $name }}"
        id="{{ $fieldId }}"
        {{ $attributes->except('bag')->merge(['class' => 'form-control jumuika-password-input'.($errors->getBag($bag)->has($name) ? ' is-invalid' : '')]) }}
        @if ($strength) data-password-strength-input @endif
    >
    <button
        type="button"
        class="jumuika-password-toggle"
        data-password-toggle
        data-label-show="{{ __('Show password') }}"
        data-label-hide="{{ __('Hide password') }}"
        aria-pressed="false"
        aria-label="{{ __('Show password') }}"
    >
        <i class="fi fi-rr-eye" data-password-icon="show" aria-hidden="true"></i>
        <i class="fi fi-rr-eye-crossed" data-password-icon="hide" aria-hidden="true"></i>
    </button>
</div>

@if ($strength)
    <div
        class="emca-password-strength"
        data-password-strength
        data-for="{{ $fieldId }}"
        data-label-weak="{{ __('Weak') }}"
        data-label-medium="{{ __('Medium') }}"
        data-label-strong="{{ __('Strong') }}"
        hidden
    >
        <div
            class="emca-password-strength__bars"
            role="meter"
            aria-valuemin="0"
            aria-valuemax="3"
            aria-valuenow="0"
            aria-label="{{ __('Password strength') }}"
        >
            <span class="emca-password-strength__bar" data-strength-bar="1"></span>
            <span class="emca-password-strength__bar" data-strength-bar="2"></span>
            <span class="emca-password-strength__bar" data-strength-bar="3"></span>
        </div>
        <div class="emca-password-strength__labels" aria-hidden="true">
            <span data-strength-label="1">{{ __('Weak') }}</span>
            <span data-strength-label="2">{{ __('Medium') }}</span>
            <span data-strength-label="3">{{ __('Strong') }}</span>
        </div>
        <p class="emca-password-strength__status mb-0" data-strength-status></p>
    </div>
@endif

@pushOnce('scripts')
    <style>
        .emca-password-strength {
            margin-top: 0.55rem;
        }

        .emca-password-strength__bars {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.35rem;
        }

        .emca-password-strength__bar {
            display: block;
            height: 0.35rem;
            border-radius: 999px;
            background: #e5e7eb;
            transition: background-color 0.18s ease;
        }

        .emca-password-strength[data-level="1"] .emca-password-strength__bar[data-strength-bar="1"] {
            background: #dc2626;
        }

        .emca-password-strength[data-level="2"] .emca-password-strength__bar[data-strength-bar="1"],
        .emca-password-strength[data-level="2"] .emca-password-strength__bar[data-strength-bar="2"] {
            background: #d97706;
        }

        .emca-password-strength[data-level="3"] .emca-password-strength__bar {
            background: #16a34a;
        }

        .emca-password-strength__labels {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.35rem;
            margin-top: 0.35rem;
            font-size: 0.75rem;
            line-height: 1.2;
            color: #98a2b3;
        }

        .emca-password-strength__labels span.is-active {
            font-weight: 650;
            color: #344054;
        }

        .emca-password-strength[data-level="1"] .emca-password-strength__labels [data-strength-label="1"].is-active {
            color: #dc2626;
        }

        .emca-password-strength[data-level="2"] .emca-password-strength__labels [data-strength-label="2"].is-active {
            color: #d97706;
        }

        .emca-password-strength[data-level="3"] .emca-password-strength__labels [data-strength-label="3"].is-active {
            color: #16a34a;
        }

        .emca-password-strength__status {
            margin-top: 0.35rem;
            font-size: 0.75rem;
            color: #667085;
        }

        .emca-password-strength__status:empty {
            display: none;
        }
    </style>
    <script>
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-password-toggle]');

            if (!button) {
                return;
            }

            const field = button.closest('[data-password-field]');
            const input = field ? field.querySelector('input') : null;

            if (!input) {
                return;
            }

            const showing = input.type === 'password';

            input.type = showing ? 'text' : 'password';
            button.setAttribute('aria-pressed', showing ? 'true' : 'false');
            button.setAttribute('aria-label', showing ? button.dataset.labelHide : button.dataset.labelShow);
            field.classList.toggle('is-visible', showing);
        });

        document.addEventListener('input', function (event) {
            const input = event.target.closest('[data-password-strength-input]');

            if (!input) {
                return;
            }

            const meter = document.querySelector('[data-password-strength][data-for="' + CSS.escape(input.id) + '"]');

            if (!meter) {
                return;
            }

            const password = input.value || '';
            const hasLength = password.length >= 9;
            const hasUpper = /\p{Lu}/u.test(password);
            const hasNumber = /\d/.test(password);
            const hasSymbol = /[^A-Za-z0-9]/.test(password);
            const baseMet = hasLength && hasUpper && hasNumber && hasSymbol;
            let level = 0;

            if (password.length > 0) {
                if (!baseMet) {
                    level = 1;
                } else if (password.length >= 12) {
                    level = 3;
                } else {
                    level = 2;
                }
            }

            const labels = {
                1: meter.dataset.labelWeak,
                2: meter.dataset.labelMedium,
                3: meter.dataset.labelStrong,
            };
            const bars = meter.querySelector('[role="meter"]');
            const status = meter.querySelector('[data-strength-status]');

            meter.hidden = level === 0;
            meter.dataset.level = String(level);

            if (bars) {
                bars.setAttribute('aria-valuenow', String(level));
            }

            meter.querySelectorAll('[data-strength-label]').forEach(function (label) {
                label.classList.toggle('is-active', Number(label.dataset.strengthLabel) === level);
            });

            if (status) {
                status.textContent = labels[level] || '';
            }
        });
    </script>
@endpushOnce
