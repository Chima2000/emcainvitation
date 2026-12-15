@props([
    'user' => null,
    'requiredFields' => false,
    'idPrefix' => 'profile-',
    'bag' => 'default',
])

@php
    $manual = \App\Support\WorldLocations::Manual;
    $current = [
        'country' => old('country', $user?->country),
        'region' => old('region', $user?->region),
        'district' => old('district', $user?->district),
        'ward' => old('ward', $user?->ward),
        'street' => old('street', $user?->street),
    ];
    $sort = function (array $names): array {
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return $names;
    };
    $countryNames = $sort(\App\Support\WorldLocations::countryNames());
    $countryListed = filled($current['country']) && in_array($current['country'], $countryNames, true);
    $regionNames = $countryListed ? $sort(\App\Support\WorldLocations::regions($current['country'])) : [];
    $regionListed = $countryListed && filled($current['region']) && in_array($current['region'], $regionNames, true);
    $districtNames = $regionListed ? $sort(\App\Support\WorldLocations::districts($current['country'], $current['region'])) : [];
    $districtListed = $regionListed && filled($current['district']) && in_array($current['district'], $districtNames, true);
    $wardNames = $districtListed ? $sort(\App\Support\WorldLocations::wards($current['country'], $current['region'], $current['district'])) : [];
    $wardListed = $districtListed && filled($current['ward']) && in_array($current['ward'], $wardNames, true);
    $levels = [
        ['key' => 'country', 'label' => __('Country'), 'placeholder' => __('Choose a country'), 'column' => 'col-md-6', 'options' => $countryNames, 'listed' => $countryListed],
        ['key' => 'region', 'label' => __('Region'), 'placeholder' => __('Choose a region'), 'column' => 'col-md-6', 'options' => $regionNames, 'listed' => $regionListed],
        ['key' => 'district', 'label' => __('District'), 'placeholder' => __('Choose a district'), 'column' => 'col-md-6', 'options' => $districtNames, 'listed' => $districtListed],
        ['key' => 'ward', 'label' => __('Ward'), 'placeholder' => __('Choose a ward'), 'column' => 'col-md-6', 'options' => $wardNames, 'listed' => $wardListed],
        ['key' => 'street', 'label' => __('Street / road'), 'placeholder' => __('Choose a street'), 'column' => 'col-12', 'options' => [], 'listed' => false],
    ];
@endphp

<div
    class="row g-3"
    data-location-fields
    data-location-required="{{ $requiredFields ? 'true' : 'false' }}"
    data-location-manual-value="{{ $manual }}"
    data-location-manual-label="{{ __('Type a name that is not listed') }}"
>
    @foreach ($levels as $level)
        @php
            $key = $level['key'];
            $isStreet = $key === 'street';
            $value = $current[$key];
            $useManual = ! $isStreet && ! $level['listed'] && filled($value);
            $selected = $level['listed'] ? $value : ($useManual ? $manual : '');
            $manualText = old($key.'_manual', $useManual ? $value : '');
        @endphp
        <div class="{{ $level['column'] }}">
            <label class="form-label" for="{{ $idPrefix }}{{ $key }}">{{ $level['label'] }}</label>
            <select
                class="form-select @error($key, $bag) is-invalid @enderror"
                id="{{ $idPrefix }}{{ $key }}"
                @unless ($isStreet) name="{{ $key }}" data-draft-field @endunless
                data-location-select="{{ $key }}"
                data-placeholder="{{ $level['placeholder'] }}"
                @if (! $isStreet && $requiredFields) data-step-required @endif
            >
                <option value="">{{ $level['placeholder'] }}</option>
                @foreach ($level['options'] as $name)
                    <option value="{{ $name }}" @selected($selected === $name)>{{ $name }}</option>
                @endforeach
                <option value="{{ $manual }}" @selected($selected === $manual)>{{ __('Type a name that is not listed') }}</option>
            </select>
            <input
                class="form-control mt-2 @error($isStreet ? $key : $key.'_manual', $bag) is-invalid @enderror"
                id="{{ $idPrefix }}{{ $key }}-manual"
                type="text"
                @if ($isStreet) name="street" @else name="{{ $key }}_manual" @endif
                value="{{ $isStreet ? ($value ?: '') : $manualText }}"
                maxlength="{{ $isStreet ? 180 : ($key === 'country' ? 100 : 120) }}"
                placeholder="{{ __('Type a name that is not listed') }}"
                autocomplete="off"
                data-location-manual="{{ $key }}"
                data-draft-field
                @if ($isStreet && $requiredFields) data-step-required @endif
                aria-label="{{ __('Type a name that is not listed') }}"
            >
            @error($key, $bag)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            @error($key.'_manual', $bag)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    @endforeach
    <div class="col-12">
        <p class="alert alert-warning d-none mb-0" role="alert" data-location-error>{{ __('The location list could not be loaded. Enter each location manually.') }}</p>
    </div>
    <script>
        (() => {
            const root = document.currentScript.parentElement;
            const manual = root.dataset.locationManualValue;

            if (root.dataset.locationBound === '1') {
                return;
            }

            root.dataset.locationBound = '1';

            root.querySelectorAll('[data-location-select]').forEach((select) => {
                const key = select.dataset.locationSelect;
                const typed = root.querySelector(`[data-location-manual="${key}"]`);

                select.addEventListener('change', () => {
                    if (! typed) {
                        return;
                    }

                    if (key === 'street') {
                        if (select.value && select.value !== manual) {
                            typed.value = select.value;
                        }

                        return;
                    }

                    if (select.value !== manual) {
                        typed.value = '';
                    }
                });

                typed?.addEventListener('input', () => {
                    if (key === 'street') {
                        return;
                    }

                    if (typed.value.trim() === '') {
                        if (select.value === manual) {
                            select.value = '';
                        }

                        return;
                    }

                    select.value = manual;
                });
            });
        })();
    </script>
</div>
