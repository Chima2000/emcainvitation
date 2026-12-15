@php
    $idPrefix = $idPrefix ?? '';
    $bag = $bag ?? 'default';
    $includePassword = $includePassword ?? true;
    $fieldId = fn (string $name): string => $idPrefix.$name;
@endphp

<x-field name="first_name" :for="$fieldId('first_name')" :bag="$bag" label="{{ __('First name') }}">
    <x-input :id="$fieldId('first_name')" name="first_name" :bag="$bag" value="{{ old('first_name', $user?->first_name ?? '') }}" autocomplete="given-name" required />
</x-field>

<x-field name="last_name" :for="$fieldId('last_name')" :bag="$bag" label="{{ __('Last name') }}">
    <x-input :id="$fieldId('last_name')" name="last_name" :bag="$bag" value="{{ old('last_name', $user?->last_name ?? '') }}" autocomplete="family-name" required />
</x-field>

<x-field name="phone" :for="$fieldId('phone')" :bag="$bag" label="{{ __('Phone number') }}">
    <x-input :id="$fieldId('phone')" name="phone" :bag="$bag" type="tel" value="{{ old('phone', $user?->phone ?? '+255') }}" placeholder="+255692586046" inputmode="tel" autocomplete="tel" required />
    <p class="form-text mb-0">{{ __('They sign in with the same number starting with 0. For +255692586046, the sign-in number is 0692586046.') }}</p>
</x-field>

<x-field name="email" :for="$fieldId('email')" :bag="$bag" label="{{ __('Email') }}">
    <x-input :id="$fieldId('email')" name="email" :bag="$bag" type="email" value="{{ old('email', $user?->email ?? '') }}" autocomplete="email" required />
</x-field>

@if ($includePassword)
    <x-field name="password" :for="$fieldId('password')" :bag="$bag" label="{{ $user ? __('New password') : __('Password') }}">
        <x-password-input :id="$fieldId('password')" name="password" :bag="$bag" autocomplete="new-password" :required="! $user" />
        <p class="form-text mb-0">{{ __('Use more than 8 characters, with an uppercase letter, a number, and a symbol.') }}</p>
        @if ($user)
            <p class="form-text mb-0">{{ __('Leave the password blank to keep the current one.') }}</p>
        @endif
    </x-field>

    <x-field name="password_confirmation" :for="$fieldId('password_confirmation')" :bag="$bag" label="{{ __('Repeat password') }}">
        <x-password-input :id="$fieldId('password_confirmation')" name="password_confirmation" :bag="$bag" autocomplete="new-password" :required="! $user" />
    </x-field>
@else
    <p class="form-text">{{ __('The system creates a temporary password and sends it to the host by SMS with the sign-in link.') }}</p>
@endif
