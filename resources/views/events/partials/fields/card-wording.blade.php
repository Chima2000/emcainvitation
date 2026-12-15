<x-field name="kicker" :for="$inputId('kicker')" :bag="$errorBag" label="{{ __('Event type on the card') }}">
    <x-input name="kicker" :id="$inputId('kicker')" :bag="$errorBag" value="{{ $previous('kicker', $current->kicker ?? '') }}" maxlength="80" placeholder="{{ $cardWording['kicker'] }}" data-preview-input="kicker" data-draft-field autocomplete="off" />
</x-field>
<x-field name="hosts_line" :for="$inputId('hosts_line')" :bag="$errorBag" label="{{ __('Who is inviting') }}">
    <x-input name="hosts_line" :id="$inputId('hosts_line')" :bag="$errorBag" value="{{ $previous('hosts_line', $current->hosts_line ?? '') }}" maxlength="255" placeholder="{{ $cardWording['hosts_line'] }}" data-preview-input="hosts_line" data-draft-field autocomplete="off" />
    <div class="form-text">{{ __('Write the names of everyone inviting, for example both families at a wedding.') }}</div>
</x-field>
<x-field name="invite_line" :for="$inputId('invite_line')" :bag="$errorBag" label="{{ __('Invitation line') }}">
    <x-input name="invite_line" :id="$inputId('invite_line')" :bag="$errorBag" value="{{ $previous('invite_line', $current->invite_line ?? '') }}" placeholder="{{ $cardWording['invite_line'] }}" data-preview-input="invite_line" data-draft-field autocomplete="off" />
</x-field>
<x-field name="guest_title_line" :for="$inputId('guest_title_line')" :bag="$errorBag" label="{{ __('Guest titles line') }}">
    <x-input name="guest_title_line" :id="$inputId('guest_title_line')" :bag="$errorBag" value="{{ $previous('guest_title_line', $current->guest_title_line ?? '') }}" placeholder="{{ $cardWording['guest_title_line'] }}" data-preview-input="guest_title_line" data-draft-field autocomplete="off" />
</x-field>
<x-field name="message" :for="$inputId('message')" :bag="$errorBag" label="{{ __('Message on the card') }}">
    <textarea id="{{ $inputId('message') }}" name="message" rows="3" class="form-control{{ $invalid('message') }}" placeholder="{{ $cardWording['message'] }}" data-preview-input="message" data-draft-field autocomplete="off">{{ $previous('message', $current->message ?? '') }}</textarea>
</x-field>
<x-field name="headline" :for="$inputId('headline')" :bag="$errorBag" label="{{ __('Card headline') }}">
    <x-input name="headline" :id="$inputId('headline')" :bag="$errorBag" value="{{ $previous('headline', $current->headline ?? '') }}" placeholder="{{ $cardWording['headline'] }}" data-preview-input="headline" data-draft-field autocomplete="off" />
</x-field>
<x-field name="dress_code" :for="$inputId('dress_code')" :bag="$errorBag" label="{{ __('Dress code') }}">
    <x-input name="dress_code" :id="$inputId('dress_code')" :bag="$errorBag" value="{{ $previous('dress_code', $current->dress_code ?? '') }}" placeholder="{{ $cardWording['dress_code'] }}" data-preview-input="dress_code" data-draft-field autocomplete="off" />
</x-field>
<div class="mb-3" data-dress-code-colors>
    <label class="form-label">{{ __('Dress code colors') }}</label>
    @error('dress_code_colors', $errorBag)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    <div data-dress-code-color-list>
        @foreach ($dressCodeColors as $colorIndex => $color)
            <div class="emca-dress-code-color-row" data-dress-code-color-row>
                <input class="emca-dress-code-color" type="color" id="{{ $inputId('dress_code_color_'.$colorIndex) }}" name="dress_code_colors[]" value="{{ $color }}" aria-label="{{ __('Dress code color') }}" data-dress-code-color-input>
                <output class="small text-body" data-dress-code-color-label>{{ $color }}</output>
                <button class="btn btn-sm btn-outline-secondary" type="button" aria-label="{{ __('Remove color') }}" data-remove-dress-code-color>{{ __('Remove') }}</button>
            </div>
        @endforeach
    </div>
    <template data-dress-code-color-template>
        <div class="emca-dress-code-color-row" data-dress-code-color-row>
            <input class="emca-dress-code-color" type="color" id="{{ $inputId('dress_code_color_template') }}" name="dress_code_colors[]" value="#940000" aria-label="{{ __('Dress code color') }}" data-dress-code-color-input>
            <output class="small text-body" data-dress-code-color-label>#940000</output>
            <button class="btn btn-sm btn-outline-secondary" type="button" aria-label="{{ __('Remove color') }}" data-remove-dress-code-color>{{ __('Remove') }}</button>
        </div>
    </template>
    <div>
        <button class="btn btn-sm btn-outline-secondary" type="button" data-add-dress-code-color>
            <i class="fi fi-rr-plus me-1"></i>{{ __('Add a color') }}
        </button>
    </div>
    @foreach ($errors->getBag($errorBag)->getMessages() as $errorField => $messages)
        @if (str_starts_with($errorField, 'dress_code_colors.'))
            @foreach ($messages as $message)
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @endforeach
        @endif
    @endforeach
</div><x-field name="closing_line" :for="$inputId('closing_line')" :bag="$errorBag" label="{{ __('Closing or scripture line') }}">
    <x-input name="closing_line" :id="$inputId('closing_line')" :bag="$errorBag" value="{{ $previous('closing_line', $current->closing_line ?? '') }}" placeholder="{{ $cardWording['closing_line'] }}" data-preview-input="closing_line" data-draft-field autocomplete="off" />
</x-field>
<x-field name="contact_line" :for="$inputId('contact_line')" :bag="$errorBag" label="{{ __('Contacts on the card') }}">
    <x-input name="contact_line" :id="$inputId('contact_line')" :bag="$errorBag" value="{{ $previous('contact_line', $current->contact_line ?? '') }}" placeholder="{{ $cardWording['contact_line'] }}" data-preview-input="contact_line" data-draft-field autocomplete="off" />
</x-field>
<p class="small text-body">{{ __('The faded text is only an example for this event type. Write your own words in each line; empty lines are left off the card.') }}</p>
