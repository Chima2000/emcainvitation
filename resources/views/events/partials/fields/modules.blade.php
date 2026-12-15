<div class="mb-3">
    <h3 class="h6 mb-1">{{ __('Event workspace modules') }}</h3>
    <p class="small text-body mb-3">{{ __('Turn sections on or off for this event. Guests stay available on every event.') }}</p>
    @foreach (\App\Support\EventModules::Optional as $moduleKey)
        @php($moduleChecked = (bool) ($enabledModules[$moduleKey] ?? true))
        <x-toggle
            :name="'enabled_modules['.$moduleKey.']'"
            :id="$inputId('module_'.$moduleKey)"
            :bag="$errorBag"
            :label="\App\Support\EventModules::labels()[$moduleKey]"
            :description="\App\Support\EventModules::descriptions()[$moduleKey]"
            :checked="$moduleChecked"
            value="1"
            data-draft-field
        />
    @endforeach
</div>