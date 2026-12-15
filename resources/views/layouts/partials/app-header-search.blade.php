@php
    $quickNavEvent = request()->route('event');
    $quickNavEvent = $quickNavEvent instanceof \App\Models\Event ? $quickNavEvent : null;
    $quickNavItems = \App\Support\AppQuickNav::for(auth()->user(), $quickNavEvent);
    $recordSearchUrl = ($recordSearchUrl ?? null);
    $searchId = 'emca-header-search-'.str_replace('.', '', uniqid('', true));
@endphp
<div class="emca-header-search position-relative w-100" data-emca-quick-search>
    <label class="visually-hidden" for="{{ $searchId }}-input">{{ __('Search modules and actions') }}</label>
    <i class="fi fi-rr-search emca-header-search__icon" aria-hidden="true"></i>
    <input
        id="{{ $searchId }}-input"
        type="search"
        class="form-control rounded-5 ps-5"
        placeholder="{{ __('Search modules or actions…') }}"
        autocomplete="off"
        spellcheck="false"
        role="combobox"
        aria-expanded="false"
        aria-controls="{{ $searchId }}-results"
        aria-autocomplete="list"
        data-emca-quick-search-input
        data-empty-label="{{ __('No matching modules or actions.') }}"
        data-records-label="{{ __('Search records for “:q”') }}"
        @if ($recordSearchUrl)
            data-record-search-url="{{ $recordSearchUrl }}"
        @endif
    >
    <div
        id="{{ $searchId }}-results"
        class="emca-header-search__results"
        role="listbox"
        hidden
        data-emca-quick-search-results
    ></div>
    <script type="application/json" data-emca-quick-search-data>@json($quickNavItems)</script>
</div>
