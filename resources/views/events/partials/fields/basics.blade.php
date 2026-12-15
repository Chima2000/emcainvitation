@php($requireStep = $requireStep ?? false)

<x-field name="title" :for="$inputId('title')" :bag="$errorBag" label="{{ __('Event title') }}">
    <x-input
        name="title"
        :id="$inputId('title')"
        :bag="$errorBag"
        value="{{ $previous('title', $current->title ?? '') }}"
        placeholder="{{ $cardWording['title'] }}"
        data-preview-input="title"
        data-draft-field
        autocomplete="off"
        :required="! $requireStep"
        :data-step-required="$requireStep ? true : null"
    />
</x-field>
<x-field name="type" :for="$inputId('type')" :bag="$errorBag" label="{{ __('Type') }}">
    <select
        id="{{ $inputId('type') }}"
        name="type"
        class="{{ $control }}{{ $invalid('type') }}"
        data-preview-input="type"
        data-draft-field
        @if ($requireStep) data-step-required @else required @endif
    >
        @php($typeOptions = $current?->type && ! $types->contains('slug', $current->type->slug) ? $types->concat([$current->type]) : $types)
        @foreach (\App\Models\EventCategory::grouped($typeOptions) as $groupLabel => $group)
            <optgroup label="{{ $groupLabel }}">
                @foreach ($group as $type)
                    <option value="{{ $type->slug }}" @selected($previous('type', $current?->type?->slug ?? ($types->first()?->slug ?? '')) === $type->slug)>{{ $type->label() }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
</x-field>
<x-field name="description" :for="$inputId('description')" :bag="$errorBag" label="{{ __('Description') }}">
    <textarea
        id="{{ $inputId('description') }}"
        name="description"
        rows="3"
        class="form-control{{ $invalid('description') }}"
        data-draft-field
        placeholder="{{ __('A short note for guests about the day') }}"
    >{{ $previous('description', $current->description ?? '') }}</textarea>
</x-field>
<div class="row">
    <div class="col-md-6">
        <x-field name="host_name" :for="$inputId('host_name')" :bag="$errorBag" label="{{ __('Host') }}">
            <x-input
                name="host_name"
                :id="$inputId('host_name')"
                :bag="$errorBag"
                value="{{ auth()->user()->name }}"
                readonly
                data-preview-input="host_name"
                :required="! $requireStep"
            />
        </x-field>
    </div>
    <div class="col-md-6">
        <x-field name="partner_name" :for="$inputId('partner_name')" :bag="$errorBag" label="{{ __('Partner, if any') }}">
            <x-input
                name="partner_name"
                :id="$inputId('partner_name')"
                :bag="$errorBag"
                value="{{ $previous('partner_name', $current->partner_name ?? '') }}"
                placeholder="{{ __('For example: Juma') }}"
                data-preview-input="partner_name"
                data-draft-field
                autocomplete="off"
            />
        </x-field>
    </div>
</div>
<x-toggle
    :name="'host_name_is_organization'"
    :id="$inputId('host_name_is_organization')"
    :bag="$errorBag"
    :label="__('Use a company or organisation name on the invitation')"
    :checked="$hostNameIsOrganization"
    data-organization-host-toggle
    data-draft-field
/>
<div class="mb-3" data-organization-host-panel @if (! $hostNameIsOrganization) hidden @endif>
    <x-field name="organization_name" :for="$inputId('organization_name')" :bag="$errorBag" label="{{ __('Company or organisation name') }}">
        <x-input
            name="organization_name"
            :id="$inputId('organization_name')"
            :bag="$errorBag"
            value="{{ $previous('organization_name', $hostNameIsOrganization ? ($current->host_name ?? '') : '') }}"
            placeholder="{{ __('For example: Upendo Foundation') }}"
            :disabled="! $hostNameIsOrganization"
            data-preview-input="organization_name"
            data-draft-field
            autocomplete="off"
        />
    </x-field>
</div>
<x-toggle
    :name="'show_hosted_by'"
    :id="$inputId('show_hosted_by')"
    :bag="$errorBag"
    :label="__('Credit the host on the card (Hosted by)')"
    :description="__('Prints the host name, host and partner, or company name near the bottom of the card.')"
    :checked="$showHostedBy"
    data-preview-input="show_hosted_by"
    data-draft-field
/>
<div class="row">
    <div class="col-md-6">
        <x-field name="event_date" :for="$inputId('event_date')" :bag="$errorBag" label="{{ __('Starts') }}">
            <x-input
                name="event_date"
                :id="$inputId('event_date')"
                :bag="$errorBag"
                type="datetime-local"
                value="{{ $previous('event_date', isset($current) ? ($current->starts_at ?? $current->event_date)->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '') }}"
                min="{{ now()->timezone(config('app.timezone'))->format('Y-m-d\T00:00') }}"
                data-preview-input="event_date"
                data-draft-field
                autocomplete="off"
                :required="! $requireStep"
                :data-step-required="$requireStep ? true : null"
            />
        </x-field>
    </div>
    <div class="col-md-6">
        <x-field name="ends_at" :for="$inputId('ends_at')" :bag="$errorBag" label="{{ __('Ends (optional)') }}">
            <x-input
                name="ends_at"
                :id="$inputId('ends_at')"
                :bag="$errorBag"
                type="datetime-local"
                value="{{ $previous('ends_at', isset($current) && $current->ends_at ? $current->ends_at->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '') }}"
                data-draft-field
                autocomplete="off"
            />
        </x-field>
    </div>
</div>
<x-field name="timezone" :for="$inputId('timezone')" :bag="$errorBag" label="{{ __('Timezone') }}">
    <select
        id="{{ $inputId('timezone') }}"
        name="timezone"
        class="{{ $control }}{{ $invalid('timezone') }}"
        data-draft-field
    >
        @foreach ($timezoneOptions as $tz => $label)
            <option value="{{ $tz }}" @selected($timezoneValue === $tz)>{{ $label }}</option>
        @endforeach
        @if (! array_key_exists((string) $timezoneValue, $timezoneOptions) && filled($timezoneValue))
            <option value="{{ $timezoneValue }}" selected>{{ $timezoneValue }}</option>
        @endif
    </select>
</x-field>
<div class="row">
    <div class="col-md-6">
        <x-field name="venue" :for="$inputId('venue')" :bag="$errorBag" label="{{ __('Venue') }}">
            <x-input
                name="venue"
                :id="$inputId('venue')"
                :bag="$errorBag"
                value="{{ $previous('venue', $current->venue ?? '') }}"
                placeholder="{{ $cardWording['venue'] }}"
                data-preview-input="venue"
                data-draft-field
                autocomplete="off"
                :required="! $requireStep"
                :data-step-required="$requireStep ? true : null"
            />
        </x-field>
    </div>
    <div class="col-md-6">
        <x-field name="address" :for="$inputId('address')" :bag="$errorBag" label="{{ __('Address') }}">
            <x-input
                name="address"
                :id="$inputId('address')"
                :bag="$errorBag"
                value="{{ $previous('address', $current->address ?? '') }}"
                placeholder="{{ __('Street, area, city') }}"
                data-draft-field
                autocomplete="off"
            />
        </x-field>
    </div>
</div>
<x-field name="maps_url" :for="$inputId('maps_url')" :bag="$errorBag" label="{{ __('Maps link (optional)') }}">
    <x-input
        name="maps_url"
        :id="$inputId('maps_url')"
        :bag="$errorBag"
        type="url"
        value="{{ $previous('maps_url', $current->maps_url ?? '') }}"
        placeholder="https://maps.google.com/..."
        data-draft-field
        autocomplete="off"
    />
</x-field>
<x-field name="cover" :for="$inputId('cover')" :bag="$errorBag" label="{{ __('Cover image (optional)') }}">
    <input
        type="file"
        name="cover"
        id="{{ $inputId('cover') }}"
        class="form-control{{ $invalid('cover') }}"
        accept="image/jpeg,image/png,image/webp"
    >
    @if (! empty($current?->cover_path))
        <p class="small text-body-secondary mb-0 mt-1">{{ __('A cover is already saved. Upload a new file to replace it.') }}</p>
    @endif
</x-field>
