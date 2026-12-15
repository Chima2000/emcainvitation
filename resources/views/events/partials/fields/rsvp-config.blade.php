@php
    $allowPlusOnes = (bool) $previous('allow_plus_ones', $current->allow_plus_ones ?? true);
    $mealPreferences = (bool) $previous('meal_preferences_enabled', $current->meal_preferences_enabled ?? false);
@endphp

<h3 class="h6 mb-3">{{ __('RSVP and event settings') }}</h3>
<p class="small text-body mb-3">{{ __('Control how guests reply, plus-ones, capacity, and door check-in.') }}</p>

<x-field name="rsvp_deadline" :for="$inputId('rsvp_deadline')" :bag="$errorBag" label="{{ __('RSVP deadline (optional)') }}">
    <x-input
        name="rsvp_deadline"
        :id="$inputId('rsvp_deadline')"
        :bag="$errorBag"
        type="datetime-local"
        value="{{ $previous('rsvp_deadline', isset($current) && $current->rsvp_deadline ? $current->rsvp_deadline->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '') }}"
        data-draft-field
        autocomplete="off"
    />
</x-field>

<input type="hidden" name="allow_plus_ones" value="0">
<x-toggle
    name="allow_plus_ones"
    :id="$inputId('allow_plus_ones')"
    :bag="$errorBag"
    :label="__('Allow plus-ones')"
    :checked="$allowPlusOnes"
    data-draft-field
/>

<div class="row">
    <div class="col-md-6">
        <x-field name="max_plus_ones" :for="$inputId('max_plus_ones')" :bag="$errorBag" label="{{ __('Max plus-ones per guest') }}">
            <x-input
                name="max_plus_ones"
                :id="$inputId('max_plus_ones')"
                :bag="$errorBag"
                type="number"
                min="0"
                max="20"
                value="{{ $previous('max_plus_ones', $current->max_plus_ones ?? '') }}"
                data-draft-field
                autocomplete="off"
            />
        </x-field>
    </div>
    <div class="col-md-6">
        <x-field name="max_attendance" :for="$inputId('max_attendance')" :bag="$errorBag" label="{{ __('Max attendance (seats)') }}">
            <x-input
                name="max_attendance"
                :id="$inputId('max_attendance')"
                :bag="$errorBag"
                type="number"
                min="1"
                value="{{ $previous('max_attendance', $current->max_attendance ?? '') }}"
                data-draft-field
                autocomplete="off"
            />
        </x-field>
    </div>
</div>

<x-field name="dress_code" :for="$inputId('dress_code')" :bag="$errorBag" label="{{ __('Dress code') }}">
    <x-input
        name="dress_code"
        :id="$inputId('dress_code')"
        :bag="$errorBag"
        value="{{ $previous('dress_code', $current->dress_code ?? '') }}"
        placeholder="{{ $cardWording['dress_code'] ?? '' }}"
        data-preview-input="dress_code"
        data-draft-field
        autocomplete="off"
    />
</x-field>

<x-field name="special_instructions" :for="$inputId('special_instructions')" :bag="$errorBag" label="{{ __('Special instructions') }}">
    <textarea
        id="{{ $inputId('special_instructions') }}"
        name="special_instructions"
        rows="3"
        class="form-control{{ $invalid('special_instructions') }}"
        data-draft-field
        placeholder="{{ __('Parking, gate code, gift notes…') }}"
    >{{ $previous('special_instructions', $current->special_instructions ?? '') }}</textarea>
</x-field>

<input type="hidden" name="meal_preferences_enabled" value="0">
<x-toggle
    name="meal_preferences_enabled"
    :id="$inputId('meal_preferences_enabled')"
    :bag="$errorBag"
    :label="__('Ask guests about meal preferences')"
    :checked="$mealPreferences"
    data-draft-field
/>
<p class="small text-body-secondary mb-3">{{ __('When this is on, the public invitation asks attending guests for a meal choice.') }}</p>

<x-field name="gift_registry_url" :for="$inputId('gift_registry_url')" :bag="$errorBag" label="{{ __('Gift registry URL') }}">
    <x-input
        name="gift_registry_url"
        :id="$inputId('gift_registry_url')"
        :bag="$errorBag"
        type="url"
        value="{{ $previous('gift_registry_url', $current->gift_registry_url ?? '') }}"
        data-draft-field
        autocomplete="off"
    />
</x-field>

@include('events.partials.fields.modules', compact(
    'control',
    'current',
    'errorBag',
    'inputId',
    'invalid',
    'previous',
    'enabledModules',
    'wizard',
))
