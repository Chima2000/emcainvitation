@extends('layouts.dashboard')

@section('title', __('Edit card'))
@section('heading', __('Edit saved card'))
@section('subheading', __('Defaults for this saved Canva card. To arrange an invitation, open Design the invitation on that event.'))

@php
    $previewDesign = $template->design();
    $previewDesign['text_slots'] = $textSlots;
    $face = $template->galleryFace();
    $previewEvent = $forEvent ?? null;
    $previewWhen = $previewEvent
        ? $previewEvent->event_date->timezone(config('app.timezone'))->translatedFormat('l, j F Y, g:i A')
        : ($face['when'] ?? __('Your date and time'));
    $previewTitle = $previewEvent?->title ?? ($face['title'] ?? $template->name);
    $previewHosts = $previewEvent?->hostsLabel() ?? ($face['hosts'] ?? __('Your names here'));
    $previewVenue = $previewEvent?->venue ?? ($face['venue'] ?? __('Your venue'));
    $previewGuest = $face['guest'] ?? __('A guest\'s name');
    $previewHeadline = $previewEvent?->cardHeadline() ?? ($template->shownHeadline() ?? __('You are invited'));
    $previewMessage = $previewEvent?->cardMessage() ?? $template->shownMessage();
    $previewDressCode = $previewEvent?->dress_code;
    $previewDressColors = $previewEvent?->dress_code_colors ?? [];
    $previewLines = $previewEvent?->weddingCardLines() ?? [];
    $slotLabels = [
        'kicker' => __('Event type'),
        'hosts' => __('Hosts'),
        'guest' => __('Guest name'),
        'title' => __('Event title'),
        'details' => __('Date and venue'),
        'message' => __('Message on the card'),
        'headline' => __('Card headline'),
        'footer' => __('Card number / QR'),
    ];
@endphp

@section('content')
    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h6 mb-0">{{ __('Words, colours and layout') }}</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('template-library.cards.update', $template) }}" class="d-grid gap-3" data-host-card-editor>
                        @csrf
                        @method('PUT')
                        @php
                            $slotsValue = old('text_slots', $textSlots);
                            $slotsValue = is_string($slotsValue) ? $slotsValue : json_encode($slotsValue);
                        @endphp
                        <input type="hidden" name="text_slots" value="{{ $slotsValue }}" data-host-card-slots>
                        <div>
                            <label class="form-label" for="host-card-name">{{ __('Card name') }}</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="host-card-name" name="name" value="{{ old('name', $template->name) }}" maxlength="80" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="host-card-category">{{ __('Event type') }}</label>
                            <select class="form-select @error('category') is-invalid @enderror" id="host-card-category" name="category" required data-host-card-category>
                                @foreach (\App\Models\EventCategory::grouped($categories) as $groupLabel => $group)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach ($group as $option)
                                            <option value="{{ $option->slug }}" @selected(old('category', $template->category?->slug) === $option->slug)>{{ $option->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="host-card-headline">{{ __('Card headline') }}</label>
                            <input type="text" class="form-control @error('default_headline') is-invalid @enderror" id="host-card-headline" name="default_headline" value="{{ old('default_headline', $template->default_headline) }}" maxlength="160" data-host-card-headline>
                            @error('default_headline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="host-card-message">{{ __('Message on the card') }}</label>
                            <textarea class="form-control @error('default_message') is-invalid @enderror" id="host-card-message" name="default_message" rows="4" maxlength="2000" data-host-card-message>{{ old('default_message', $template->default_message) }}</textarea>
                            @error('default_message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3">
                            @foreach (['paper' => __('Paper colour'), 'ink' => __('Text colour'), 'accent' => __('Accent colour')] as $colorField => $colorLabel)
                                <div class="col-4">
                                    <label class="form-label" for="host-card-{{ $colorField }}">{{ $colorLabel }}</label>
                                    <input type="color" class="form-control form-control-color w-100 @error($colorField) is-invalid @enderror" id="host-card-{{ $colorField }}" name="{{ $colorField }}" value="{{ old($colorField, $template->{$colorField}) }}" required data-host-card-color="{{ $colorField }}">
                                    @error($colorField)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                        <div>
                            <label class="form-label" for="host-card-font">{{ __('Font for names and headline') }}</label>
                            <select class="form-select @error('font') is-invalid @enderror" id="host-card-font" name="font" data-host-card-font>
                                @foreach ($fonts as $font)
                                    <option value="{{ $font->value }}" data-family="{{ $font->family() }}" style="font-family: {{ $font->family() }};" @selected(old('font', $template->font->value) === $font->value)>{{ $font->label() }}</option>
                                @endforeach
                            </select>
                            @error('font')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label">{{ __('Layout') }}</label>
                            <div class="row g-2">
                                @foreach ($layouts as $layout)
                                    <div class="col-sm-6">
                                        <label class="d-flex gap-2 border rounded-3 p-3 h-100 emca-design-choice">
                                            <input type="radio" class="form-check-input mt-1 flex-shrink-0" name="layout" value="{{ $layout->value }}" @checked(old('layout', $template->layout->value) === $layout->value) data-host-card-layout>
                                            <span>
                                                <span class="d-block fw-semibold">{{ $layout->label() }}</span>
                                                <small class="text-body">{{ $layout->description() }}</small>
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('layout')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="border rounded-3 p-3" data-host-card-slot-tools>
                            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                                <h3 class="h6 mb-0">{{ __('Text positions') }}</h3>
                                <button type="button" class="btn btn-sm btn-light" data-host-card-reset-slots>{{ __('Reset positions') }}</button>
                            </div>
                            <p class="small text-body mb-3">{{ __('Drag to move or resize a text block on the preview, or fine-tune it here.') }}</p>
                            <div class="mb-3">
                                <label class="form-label" for="host-card-slot-key">{{ __('Text block') }}</label>
                                <select class="form-select" id="host-card-slot-key" data-host-card-slot-key>
                                    @foreach ($slotLabels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="host-card-slot-top">{{ __('Top %') }}</label>
                                    <input type="number" class="form-control" id="host-card-slot-top" min="0" max="100" step="0.5" data-host-card-slot-top>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="host-card-slot-left">{{ __('Left %') }}</label>
                                    <input type="number" class="form-control" id="host-card-slot-left" min="0" max="100" step="0.5" data-host-card-slot-left>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="host-card-slot-width">{{ __('Width %') }}</label>
                                    <input type="number" class="form-control" id="host-card-slot-width" min="10" max="100" step="0.5" data-host-card-slot-width>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="host-card-slot-height">{{ __('Height %') }}</label>
                                    <input type="number" class="form-control" id="host-card-slot-height" min="4" max="100" step="0.5" data-host-card-slot-height placeholder="{{ __('Auto') }}">
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label" for="host-card-slot-align">{{ __('Align') }}</label>
                                <select class="form-select" id="host-card-slot-align" data-host-card-slot-align>
                                    <option value="left">{{ __('Left') }}</option>
                                    <option value="center">{{ __('Center') }}</option>
                                    <option value="right">{{ __('Right') }}</option>
                                </select>
                            </div>
                            @error('text_slots')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">{{ __('Save card contents') }}</button>
                            <a href="{{ route('template-library.index', array_filter(['category' => $template->category?->slug, 'event' => ($forEvent ?? null)?->id, 'mine' => ($forEvent ?? null) ? 1 : null])) }}" class="btn btn-light">{{ __('Back to templates') }}</a>
                        </div>
                    </form>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        @if ($forEvent ?? null)
                            <form method="POST" action="{{ route('events.design.use-template', $forEvent) }}">
                                @csrf
                                <input type="hidden" name="invitation_template_id" value="{{ $template->id }}">
                                <button type="submit" class="btn btn-primary">{{ __('Use this card') }}</button>
                            </form>
                        @else
                            <x-new-event variant="primary" :data-emca-fill="json_encode(array_filter(['invitation_template_id' => $template->id, 'type' => $template->category?->is_active ? $template->category->slug : null]))">
                                {{ __('Use this card') }}
                            </x-new-event>
                        @endif
                    </div>
                </div>
            </div>
            <div class="alert alert-light border mt-3 mb-0" role="status">
                @if ($forEvent ?? null)
                    {{ __('Using this card puts it on :title and opens that event’s design page.', ['title' => $forEvent->title]) }}
                @else
                    {{ __('Names, date and venue come from each event. Edit those on the event after you use this card.') }}
                @endif
            </div>
            <form method="POST" action="{{ route('template-library.cards.destroy', $template) }}" class="mt-3" data-emca-confirm="{{ __('Delete :name? Events that used it keep their details with the default design.', ['name' => $template->name]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">{{ __('Delete card') }}</button>
            </form>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <h2 class="card-title h6 mb-0">{{ __('Live invitation preview') }}</h2>
                    @if (filled($template->canva_design_id))
                        <a href="{{ route('canva.library') }}" class="btn btn-sm btn-light" target="_blank" rel="noopener">{{ __('Edit card in Canva') }}</a>
                    @endif
                </div>
                <div class="card-body">
                    <x-invitation-card
                        data-host-card-preview
                        @class(['is-editing', 'jp-card--sample' => ! $previewEvent])
                        :design="$previewDesign"
                        :kicker="$previewEvent?->cardKicker() ?? $template->category?->label()"
                        :title="$previewTitle"
                        :hosts="$previewHosts"
                        :guest-name="$previewGuest"
                        :headline="$previewHeadline"
                        :when="$previewWhen"
                        :venue="$previewVenue"
                        :message="$previewMessage"
                        :dress-code="$previewDressCode"
                        :dress-code-colors="$previewDressColors"
                        :lines="$previewLines"
                        :placeholders="! $previewEvent"
                        serial="JP-0001"
                    />
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-host-card-editor]');
            const preview = document.querySelector('[data-host-card-preview]');
            const slotsInput = form?.querySelector('[data-host-card-slots]');
            const slotKey = form?.querySelector('[data-host-card-slot-key]');
            const slotTop = form?.querySelector('[data-host-card-slot-top]');
            const slotLeft = form?.querySelector('[data-host-card-slot-left]');
            const slotWidth = form?.querySelector('[data-host-card-slot-width]');
            const slotHeight = form?.querySelector('[data-host-card-slot-height]');
            const slotAlign = form?.querySelector('[data-host-card-slot-align]');
            const resetSlots = form?.querySelector('[data-host-card-reset-slots]');

            if (!form || !preview || !slotsInput) {
                return;
            }

            const layouts = @json(collect($layouts)->map->value->values());
            const fallbackHeadline = @json(__('You are invited'));
            const defaults = @json(\App\Support\CardTextSlots::defaults());
            let slots = (() => {
                try {
                    return { ...defaults, ...JSON.parse(slotsInput.value || '{}') };
                } catch (error) {
                    return { ...defaults };
                }
            })();
            let activeKey = slotKey?.value || 'headline';
            let slotBindings = null;

            const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
            const round = (value) => Math.round(value * 2) / 2;

            const writeSlots = () => {
                slotsInput.value = JSON.stringify(slots);
            };

            const applySlotStyles = () => {
                preview.querySelectorAll('[data-card-slot]').forEach((node) => {
                    const key = node.dataset.cardSlot;
                    const slot = slots[key];

                    node.classList.toggle('is-active', key === activeKey);

                    if (!slot) {
                        return;
                    }

                    node.style.top = `${slot.top}%`;
                    node.style.left = `${slot.left}%`;
                    node.style.width = `${slot.width}%`;
                    node.style.textAlign = slot.align;

                    if (typeof slot.height === 'number') {
                        node.style.height = `${slot.height}%`;
                    } else {
                        node.style.removeProperty('height');
                    }
                });

                slotBindings?.paintHandles();
            };

            const syncTools = () => {
                const slot = slots[activeKey] || defaults[activeKey];

                if (!slot) {
                    return;
                }

                if (slotKey) {
                    slotKey.value = activeKey;
                }

                if (slotTop) {
                    slotTop.value = slot.top;
                }

                if (slotLeft) {
                    slotLeft.value = slot.left;
                }

                if (slotWidth) {
                    slotWidth.value = slot.width;
                }

                if (slotHeight) {
                    slotHeight.value = typeof slot.height === 'number' ? slot.height : '';
                }

                if (slotAlign) {
                    slotAlign.value = slot.align;
                }
            };

            const selectSlot = (key) => {
                if (!slots[key]) {
                    return;
                }

                activeKey = key;
                syncTools();
                applySlotStyles();
            };

            const updateActiveSlot = (patch) => {
                const next = {
                    ...slots[activeKey],
                    ...patch,
                };

                if (Object.prototype.hasOwnProperty.call(patch, 'height') && (patch.height === null || patch.height === '')) {
                    delete next.height;
                }

                slots[activeKey] = next;
                writeSlots();
                syncTools();
                applySlotStyles();
            };

            const render = () => {
                const font = form.querySelector('[data-host-card-font]')?.selectedOptions[0];
                const layout = form.querySelector('[name="layout"]:checked')?.value || 'classic';
                const category = form.querySelector('[data-host-card-category]')?.selectedOptions[0]?.textContent?.trim() || '';
                const headline = form.querySelector('[data-host-card-headline]')?.value.trim() || fallbackHeadline;
                const message = form.querySelector('[data-host-card-message]')?.value.trim() || '';

                form.querySelectorAll('[data-host-card-color]').forEach((input) => {
                    preview.style.setProperty(`--jp-${input.dataset.hostCardColor}`, input.value);
                });

                if (font?.dataset.family) {
                    preview.style.setProperty('--jp-font', font.dataset.family);
                }

                layouts.forEach((name) => preview.classList.toggle(`jp-card--${name}`, name === layout));

                const kicker = preview.querySelector('[data-card-field="kicker"]');
                const headlineField = preview.querySelector('[data-card-field="headline"]');
                const messageField = preview.querySelector('[data-card-field="message"]');

                if (kicker) {
                    kicker.textContent = category;
                }

                if (headlineField) {
                    headlineField.textContent = headline;
                }

                if (messageField) {
                    messageField.textContent = message;
                    messageField.hidden = message === '';
                }

                applySlotStyles();
            };

            const attachSlotInteractions = () => {
                if (typeof window.emcaBindCardSlotInteractions !== 'function') {
                    window.setTimeout(attachSlotInteractions, 20);

                    return;
                }

                slotBindings = window.emcaBindCardSlotInteractions({
                    preview,
                    getSlots: () => slots,
                    setSlots: (next) => {
                        slots = next;
                    },
                    selectSlot,
                    onChange: () => {
                        writeSlots();
                        syncTools();
                        applySlotStyles();
                    },
                });
                applySlotStyles();
            };

            attachSlotInteractions();

            slotKey?.addEventListener('change', () => selectSlot(slotKey.value));
            slotTop?.addEventListener('input', () => updateActiveSlot({ top: round(clamp(Number(slotTop.value) || 0, 0, 100)) }));
            slotLeft?.addEventListener('input', () => updateActiveSlot({ left: round(clamp(Number(slotLeft.value) || 0, 0, 100)) }));
            slotWidth?.addEventListener('input', () => updateActiveSlot({ width: round(clamp(Number(slotWidth.value) || 10, 10, 100)) }));
            slotHeight?.addEventListener('input', () => {
                if (slotHeight.value === '') {
                    updateActiveSlot({ height: null });

                    return;
                }

                updateActiveSlot({ height: round(clamp(Number(slotHeight.value) || 4, 4, 100)) });
            });
            slotAlign?.addEventListener('change', () => updateActiveSlot({ align: slotAlign.value }));
            resetSlots?.addEventListener('click', () => {
                slots = { ...defaults };
                writeSlots();
                selectSlot(activeKey);
            });

            form.addEventListener('input', render);
            form.addEventListener('change', render);
            writeSlots();
            syncTools();
            render();
        })();
    </script>
@endpush
