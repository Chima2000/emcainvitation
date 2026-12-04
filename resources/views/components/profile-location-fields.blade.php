@props([
    'user' => null,
    'requiredFields' => false,
    'idPrefix' => 'profile-',
])

@php
    $currentCountry = old('country', $user?->country);
    $currentRegion = old('region', $user?->region);
    $currentDistrict = old('district', $user?->district);
    $currentWard = old('ward', $user?->ward);
    $manual = \App\Support\WorldLocations::Manual;
    $isManualCountry = filled($currentCountry) && ! in_array($currentCountry, \App\Support\WorldLocations::countryNames(), true);
    $countrySelectValue = $isManualCountry ? $manual : ($currentCountry ?: '');
    $regions = filled($currentCountry) && ! $isManualCountry
        ? \App\Support\WorldLocations::regions($currentCountry)
        : [];
    $districts = filled($currentCountry) && ! $isManualCountry
        ? \App\Support\WorldLocations::districts($currentCountry, $currentRegion)
        : [];
    $wards = filled($currentCountry) && ! $isManualCountry
        ? \App\Support\WorldLocations::wards($currentCountry, $currentRegion, $currentDistrict)
        : [];
@endphp

<div
    class="row g-3"
    data-location-fields
    data-location-required="{{ $requiredFields ? 'true' : 'false' }}"
    data-location-manual-label="{{ __('Not listed (enter manually)') }}"
    data-location-search-label="{{ __('Search…') }}"
>
    <div class="col-md-6">
        <label class="form-label" for="{{ $idPrefix }}country">{{ __('Country') }}</label>
        <input type="search" class="form-control form-control-sm mb-2" data-location-search="country" placeholder="{{ __('Search countries') }}" autocomplete="off">
        <select class="form-select @error('country') is-invalid @enderror" id="{{ $idPrefix }}country" name="country" data-location-country data-current="{{ $currentCountry }}" data-draft-field @if ($requiredFields) data-step-required @endif>
            <option value="">{{ __('Choose a country') }}</option>
            @foreach (\App\Support\WorldLocations::countryNames() as $countryName)
                <option value="{{ $countryName }}" @selected($countrySelectValue === $countryName)>{{ $countryName }}</option>
            @endforeach
            <option value="{{ $manual }}" @selected($countrySelectValue === $manual)>{{ __('Not listed (enter manually)') }}</option>
        </select>
        <div @class(['mt-2', 'd-none' => $countrySelectValue !== $manual]) data-location-manual-panel="country">
            <input class="form-control @error('country_manual') is-invalid @enderror" type="text" name="country_manual" value="{{ old('country_manual', $isManualCountry ? $currentCountry : '') }}" data-location-manual="country" data-draft-field placeholder="{{ __('Enter country') }}">
            @error('country_manual')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        @error('country')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $idPrefix }}region">{{ __('Region') }}</label>
        <input type="search" class="form-control form-control-sm mb-2" data-location-search="region" placeholder="{{ __('Search regions') }}" autocomplete="off">
        <select class="form-select @error('region') is-invalid @enderror" id="{{ $idPrefix }}region" name="region" data-location-region data-current="{{ $currentRegion }}" data-draft-field @if ($requiredFields) data-step-required @endif>
            <option value="">{{ __('Choose a region') }}</option>
            @foreach ($regions as $regionName)
                <option value="{{ $regionName }}" @selected($currentRegion === $regionName)>{{ $regionName }}</option>
            @endforeach
            <option value="{{ $manual }}" @selected($currentRegion && ! in_array($currentRegion, $regions, true))>{{ __('Not listed (enter manually)') }}</option>
        </select>
        <div @class(['mt-2', 'd-none' => ! ($currentRegion && ! in_array($currentRegion, $regions, true))]) data-location-manual-panel="region">
            <input class="form-control @error('region_manual') is-invalid @enderror" type="text" name="region_manual" value="{{ old('region_manual', $currentRegion && ! in_array($currentRegion, $regions, true) ? $currentRegion : '') }}" data-location-manual="region" data-draft-field placeholder="{{ __('Enter region') }}">
            @error('region_manual')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        @error('region')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $idPrefix }}district">{{ __('District') }}</label>
        <input type="search" class="form-control form-control-sm mb-2" data-location-search="district" placeholder="{{ __('Search districts') }}" autocomplete="off">
        <select class="form-select @error('district') is-invalid @enderror" id="{{ $idPrefix }}district" name="district" data-location-district data-current="{{ $currentDistrict }}" data-draft-field @if ($requiredFields) data-step-required @endif>
            <option value="">{{ __('Choose a district') }}</option>
            @foreach ($districts as $districtName)
                <option value="{{ $districtName }}" @selected($currentDistrict === $districtName)>{{ $districtName }}</option>
            @endforeach
            <option value="{{ $manual }}" @selected($currentDistrict && ! in_array($currentDistrict, $districts, true))>{{ __('Not listed (enter manually)') }}</option>
        </select>
        <div @class(['mt-2', 'd-none' => ! ($currentDistrict && ! in_array($currentDistrict, $districts, true))]) data-location-manual-panel="district">
            <input class="form-control @error('district_manual') is-invalid @enderror" type="text" name="district_manual" value="{{ old('district_manual', $currentDistrict && ! in_array($currentDistrict, $districts, true) ? $currentDistrict : '') }}" data-location-manual="district" data-draft-field placeholder="{{ __('Enter district') }}">
            @error('district_manual')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        @error('district')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="{{ $idPrefix }}ward">{{ __('Ward') }}</label>
        <input type="search" class="form-control form-control-sm mb-2" data-location-search="ward" placeholder="{{ __('Search wards') }}" autocomplete="off">
        <select class="form-select @error('ward') is-invalid @enderror" id="{{ $idPrefix }}ward" name="ward" data-location-ward data-current="{{ $currentWard }}" data-draft-field @if ($requiredFields) data-step-required @endif>
            <option value="">{{ __('Choose a ward') }}</option>
            @foreach ($wards as $wardName)
                <option value="{{ $wardName }}" @selected($currentWard === $wardName)>{{ $wardName }}</option>
            @endforeach
            <option value="{{ $manual }}" @selected($currentWard && ! in_array($currentWard, $wards, true))>{{ __('Not listed (enter manually)') }}</option>
        </select>
        <div @class(['mt-2', 'd-none' => ! ($currentWard && ! in_array($currentWard, $wards, true))]) data-location-manual-panel="ward">
            <input class="form-control @error('ward_manual') is-invalid @enderror" type="text" name="ward_manual" value="{{ old('ward_manual', $currentWard && ! in_array($currentWard, $wards, true) ? $currentWard : '') }}" data-location-manual="ward" data-draft-field placeholder="{{ __('Enter ward') }}">
            @error('ward_manual')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        @error('ward')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <p class="alert alert-warning d-none mb-0" role="alert" data-location-error>{{ __('The location list could not be loaded. Enter each location manually.') }}</p>
    </div>
</div>
