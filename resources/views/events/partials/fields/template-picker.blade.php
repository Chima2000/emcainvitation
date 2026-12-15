@unless (! empty($hideTemplatePicker))
@php($confirmTemplateChange = $confirmTemplateChange ?? false)
<div
    class="mb-3"
    data-template-picker
    @if ($confirmTemplateChange)
        data-template-change-confirm="{{ __('Switch card? Text positions you moved on the preview will reset to the new card.') }}"
    @endif
>
    <label class="form-label" for="{{ $inputId('template_search') }}">{{ __('Template') }}</label>
    <div class="emca-template-search">
        <input
            type="search"
            id="{{ $inputId('template_search') }}"
            class="form-control"
            placeholder="{{ __('Search templates') }}"
            value="{{ $selectedTemplateName }}"
            autocomplete="off"
            data-template-select-search
            aria-controls="{{ $inputId('template_results') }}"
            aria-expanded="false"
            aria-autocomplete="list"
        >
        <button class="emca-template-search-toggle" type="button" data-template-menu-toggle aria-label="{{ __('Show templates') }}" aria-controls="{{ $inputId('template_results') }}" aria-expanded="false">
            <i class="fi fi-rr-angle-small-down" aria-hidden="true"></i>
        </button>
    </div>
    <div class="emca-template-results{{ $invalid('invitation_template_id') }}" id="{{ $inputId('template_results') }}" data-template-results hidden>
        <label class="emca-template-choice" data-template-none>
            <input type="radio" name="invitation_template_id" value="" @checked($selectedTemplateId === '') data-draft-field>
            <span>{{ __('No template yet') }}</span>
        </label>
        @foreach ($templates as $template)
            @php($templatePreview = $template->previewPayload())
            <label
                class="emca-template-choice"
                data-template-choice
                data-template-id="{{ $template->id }}"
                data-template-name="{{ strtolower($template->name.' '.($template->description ?? '')) }}"
                data-template-preview="{{ json_encode($templatePreview, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
            >
                <input type="radio" name="invitation_template_id" value="{{ $template->id }}" @disabled(auth()->user()->isLead() && $template->host_only) @checked(! (auth()->user()->isLead() && $template->host_only) && $selectedTemplateId === (string) $template->id) data-draft-field>
                <span>
                    {{ $template->name }}
                    @if ($template->isHostCard())
                        <span class="text-success">· {{ __('My card') }}</span>
                    @elseif ($template->host_only)
                        <span class="text-body">· {{ __('For hosts') }}</span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>
    <div class="emca-template-hover-preview" data-template-hover-preview hidden aria-hidden="true">
        <div class="emca-template-hover-preview__card" data-template-hover-card></div>
        <p class="emca-template-hover-preview__name small mb-0 mt-2" data-template-hover-name></p>
    </div>
    <p class="small text-body mt-2 mb-0" data-template-select-empty hidden>{{ __('No templates match that search.') }}</p>
    @error('invitation_template_id', $errorBag)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
@endunless