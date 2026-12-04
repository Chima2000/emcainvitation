@extends('layouts.dashboard')

@section('title', __('Edit invitation'))
@section('heading', __('Edit invitation'))
@section('subheading')
    <a href="{{ route('events.show', $event) }}">{{ __('Back to :title', ['title' => $event->title]) }}</a>
    <span class="text-body"> · {{ __('Event details, card look and text positions in one place.') }}</span>
@endsection

@php
    $when = $event->event_date->timezone(config('app.timezone'))->translatedFormat('l, j F Y, g:i A');
    $templateData = $templates->mapWithKeys(fn ($template) => [$template->id => [
        'kicker' => $template->category->label(),
        'paper' => $template->paper,
        'ink' => $template->ink,
        'accent' => $template->accent,
        'font' => $template->font->value,
        'layout' => $template->layout->value,
        'background_url' => $template->backgroundUrl(),
        'portrait_url' => $template->portraitUrl(),
        'portrait_slot' => $template->portraitSlot(),
        'scene' => $template->scene(),
        'text_slots' => \App\Support\CardTextSlots::forEditor($template->textSlots()),
        'headline' => $template->shownHeadline(),
        'message' => $template->shownMessage(),
    ]])->put('', [
        'kicker' => $event->type->label(),
        'paper' => $defaultDesign['paper'],
        'ink' => $defaultDesign['ink'],
        'accent' => $defaultDesign['accent'],
        'font' => $defaultDesign['font']->value,
        'layout' => $defaultDesign['layout']->value,
        'background_url' => null,
        'portrait_url' => null,
        'portrait_slot' => null,
        'scene' => null,
        'text_slots' => \App\Support\CardTextSlots::defaults(),
        'headline' => null,
        'message' => null,
    ]);
    $ownBackgroundUrl = ! empty($custom['background_path']) ? '/storage/'.ltrim(str_replace('\\', '/', $custom['background_path']), '/') : null;
    $ownPortraitUrl = ! empty($custom['portrait_path']) ? '/storage/'.ltrim(str_replace('\\', '/', $custom['portrait_path']), '/') : null;
    $selectedTemplateId = (string) old('invitation_template_id', $event->invitation_template_id ?? '');
    $templatePreviewLimit = 6;
    $orderedTemplates = $templates->values();
    $selectedTemplate = $orderedTemplates->first(fn ($template): bool => (string) $template->id === $selectedTemplateId);

    if ($selectedTemplate) {
        $orderedTemplates = $orderedTemplates
            ->reject(fn ($template): bool => $template->is($selectedTemplate))
            ->prepend($selectedTemplate)
            ->values();
    }

    $shownTemplates = $orderedTemplates->take($templatePreviewLimit);
    $moreTemplates = $orderedTemplates->slice($templatePreviewLimit)->values();
@endphp

@section('content')
    <form method="POST" action="{{ route('events.design.update', $event) }}" enctype="multipart/form-data" data-card-designer>
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-xl-6 order-2 order-xl-1">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Event details') }}</h2>
                        <small class="text-body">{{ __('Title, hosts, date, venue and dress colours. The live preview updates as you type.') }}</small>
                    </div>
                    <div class="card-body">
                        @include('events.partials.fields', [
                            'fieldId' => 'invite-',
                            'hideTemplatePicker' => true,
                            'showIntent' => true,
                        ])
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Card artwork') }}</h2>
                        <small class="text-body">{{ __('Pick a catalog card or one of your Canva cards, then place the text on the preview.') }}</small>
                    </div>
                    <div class="card-body">
                        <label class="form-label" for="template-search">{{ __('Search templates') }}</label>
                        <input type="search" id="template-search" class="form-control mb-3" placeholder="{{ __('Search templates') }}" data-template-search>
                        @if ($selectedTemplateId === '')
                            <input type="hidden" name="invitation_template_id" value="">
                        @endif
                        <div class="row g-2">
                            <div class="col-6 col-md-4">
                                <a href="{{ route('template-library.index', ['event' => $event]) }}" class="d-block border rounded-3 p-2 h-100 text-decoration-none emca-design-choice">
                                    <span class="d-flex align-items-center justify-content-center rounded-2 border text-center small text-body" style="min-height: 92px; background: {{ $defaultDesign['paper'] }};">{{ __('Browse all cards') }}</span>
                                    <span class="d-block small fw-semibold mt-2 text-body">{{ __('Templates') }}</span>
                                </a>
                            </div>
                            @foreach ($shownTemplates as $template)
                                @include('events.partials.design-template-choice', ['template' => $template, 'selectedTemplateId' => $selectedTemplateId])
                            @endforeach
                        </div>
                        @if ($moreTemplates->isNotEmpty())
                            @include('partials.view-more', ['id' => 'design-template-more', 'open' => false])
                            <div class="row g-2 mt-1" id="design-template-more" hidden>
                                @foreach ($moreTemplates as $template)
                                    @include('events.partials.design-template-choice', ['template' => $template, 'selectedTemplateId' => $selectedTemplateId])
                                @endforeach
                            </div>
                        @endif
                        @error('invitation_template_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Artwork') }}</h2>
                        <small class="text-body">{{ __('Edit this event’s Canva card, bring the picture back, or pick one of your saved Canva templates.') }}</small>
                    </div>
                    <div class="card-body d-flex flex-wrap gap-2">
                        @if (auth()->user()->isLead())
                            <button type="button" class="btn btn-light" disabled>{{ __('Open Canva') }}</button>
                        @else
                            <a href="{{ route('canva.event', $event) }}" class="btn btn-primary" target="_blank" rel="noopener">{{ __('Edit card in Canva') }}</a>
                            @if (filled($event->card_design['canva_design_id'] ?? null) || filled($event->template?->canva_design_id))
                                <form method="POST" action="{{ route('canva.event.import', $event) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-light">{{ __('Bring picture back') }}</button>
                                </form>
                            @endif
                            <a href="{{ route('template-library.index', ['event' => $event, 'mine' => 1]) }}" class="btn btn-light">{{ __('Pick from my templates') }}</a>
                        @endif
                        @error('canva')<div class="invalid-feedback d-block w-100">{{ $message }}</div>@enderror
                    </div>
                </div>

                @if (auth()->user()->isLead())
                    <div class="alert alert-warning" role="status">
                        <strong class="d-block">{{ __('This stays locked during a trial') }}</strong>
                        {{ __('Custom colours, fonts and your own picture open after you become a host.') }}
                        <a href="{{ route('become-host.create') }}">{{ __('Become a host') }}</a>
                    </div>
                @else
                <div class="card">
                    <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <div>
                            <h2 class="card-title h6 mb-1">{{ __('Colours, font and layout') }}</h2>
                            <small class="text-body">{{ __('These stay on this invitation even if you refresh the picture in Canva.') }}</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" data-designer-reset>
                            <i class="fi fi-rr-rotate-left me-1"></i> {{ __('Back to the template look') }}
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            @foreach (['paper' => __('Paper colour'), 'ink' => __('Text colour'), 'accent' => __('Accent colour')] as $colorField => $colorLabel)
                                <div class="col-4">
                                    <label class="form-label" for="design-{{ $colorField }}">{{ $colorLabel }}</label>
                                    <input type="color" class="form-control form-control-color w-100 @error($colorField) is-invalid @enderror" id="design-{{ $colorField }}" name="{{ $colorField }}" value="{{ old($colorField, $design[$colorField]) }}" required>
                                    @error($colorField)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="design-font">{{ __('Font for names and headline') }}</label>
                            <select class="form-select @error('font') is-invalid @enderror" id="design-font" name="font">
                                @foreach ($fonts as $font)
                                    <option value="{{ $font->value }}" data-family="{{ $font->family() }}" style="font-family: {{ $font->family() }};" @selected(old('font', $design['font']->value) === $font->value)>{{ $font->label() }}</option>
                                @endforeach
                            </select>
                            @error('font')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <label class="form-label">{{ __('Layout') }}</label>
                        <div class="row g-2">
                            @foreach ($layouts as $layout)
                                <div class="col-sm-6">
                                    <label class="d-flex gap-2 border rounded-3 p-3 h-100 emca-design-choice">
                                        <input type="radio" class="form-check-input mt-1 flex-shrink-0" name="layout" value="{{ $layout->value }}" @checked(old('layout', $design['layout']->value) === $layout->value)>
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
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Background picture') }}</h2>
                        <small class="text-body">{{ __('Optional. A photo of the couple, the venue or a pattern. JPG, PNG or WEBP up to 4 MB.') }}</small>
                    </div>
                    <div class="card-body">
                        @if ($ownBackgroundUrl)
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <img src="{{ $ownBackgroundUrl }}" alt="" class="rounded-2 border" style="width: 72px; height: 72px; object-fit: cover;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="design-remove-background" name="remove_background" value="1" data-designer-remove-background>
                                    <label class="form-check-label" for="design-remove-background">{{ __('Remove my picture') }}</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" class="form-control @error('background') is-invalid @enderror" name="background" accept="image/jpeg,image/png,image/webp" data-designer-background>
                        @error('background')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-check form-switch mt-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="design-hide-template-background" name="hide_template_background" value="1" data-designer-hide-template-background @checked(old('hide_template_background', ! empty($custom['hide_background'])))>
                            <label class="form-check-label" for="design-hide-template-background">{{ __('Do not use the template picture') }}</label>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Your photo') }}</h2>
                        <small class="text-body">{{ __('On a card with a photo frame, this picture replaces the sample and stays in that same place. JPG, PNG or WEBP up to 4 MB.') }}</small>
                    </div>
                    <div class="card-body">
                        @if ($ownPortraitUrl)
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <img src="{{ $ownPortraitUrl }}" alt="" class="rounded-2 border" style="width: 72px; height: 72px; object-fit: cover;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="design-remove-portrait" name="remove_portrait" value="1" data-designer-remove-portrait>
                                    <label class="form-check-label" for="design-remove-portrait">{{ __('Use the sample photo') }}</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" class="form-control @error('portrait') is-invalid @enderror" name="portrait" accept="image/jpeg,image/png,image/webp" data-designer-portrait>
                        @error('portrait')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                @endif

                @unless (auth()->user()->isLead())
                    @php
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
                        $slotsValue = old('text_slots', $textSlots);
                        $slotsValue = is_string($slotsValue) ? $slotsValue : json_encode($slotsValue);
                    @endphp
                    <div class="card">
                        <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
                            <div>
                                <h2 class="card-title h6 mb-1">{{ __('Text positions') }}</h2>
                                <small class="text-body">{{ __('Drag blocks to move or resize them on the preview. This invitation keeps the layout you save here.') }}</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-light" data-designer-reset-slots>{{ __('Reset positions') }}</button>
                        </div>
                        <div class="card-body" data-designer-slot-tools>
                            <input type="hidden" name="text_slots" value="{{ $slotsValue }}" data-designer-slots>
                            <div class="mb-3">
                                <label class="form-label" for="designer-slot-key">{{ __('Text block') }}</label>
                                <select class="form-select" id="designer-slot-key" data-designer-slot-key>
                                    @foreach ($slotLabels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="designer-slot-top">{{ __('Top %') }}</label>
                                    <input type="number" class="form-control" id="designer-slot-top" min="0" max="100" step="0.5" data-designer-slot-top>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="designer-slot-left">{{ __('Left %') }}</label>
                                    <input type="number" class="form-control" id="designer-slot-left" min="0" max="100" step="0.5" data-designer-slot-left>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="designer-slot-width">{{ __('Width %') }}</label>
                                    <input type="number" class="form-control" id="designer-slot-width" min="10" max="100" step="0.5" data-designer-slot-width>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label class="form-label" for="designer-slot-height">{{ __('Height %') }}</label>
                                    <input type="number" class="form-control" id="designer-slot-height" min="4" max="100" step="0.5" data-designer-slot-height placeholder="{{ __('Auto') }}">
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label" for="designer-slot-align">{{ __('Align') }}</label>
                                <select class="form-select" id="designer-slot-align" data-designer-slot-align>
                                    <option value="left">{{ __('Left') }}</option>
                                    <option value="center">{{ __('Center') }}</option>
                                    <option value="right">{{ __('Right') }}</option>
                                </select>
                            </div>
                            @error('text_slots')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2 justify-content-between">
                            <button type="submit" form="delete-event-form" class="btn btn-outline-danger">{{ __('Delete event') }}</button>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('events.show', $event) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                                <button type="submit" class="btn btn-light" name="intent" value="draft"><i class="fi fi-rr-disk me-1"></i> {{ __('Save draft') }}</button>
                                @unless (auth()->user()->isLead())
                                    <button type="submit" class="btn btn-primary" name="intent" value="submit">{{ __('Submit for verification') }}</button>
                                @endunless
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card">
                        <div class="card-footer d-flex flex-wrap gap-2 justify-content-between">
                            <button type="submit" form="delete-event-form" class="btn btn-outline-danger">{{ __('Delete event') }}</button>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('events.show', $event) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                                <button type="submit" class="btn btn-light" name="intent" value="draft"><i class="fi fi-rr-disk me-1"></i> {{ __('Save draft') }}</button>
                                @unless (auth()->user()->isLead())
                                    <button type="submit" class="btn btn-primary" name="intent" value="submit">{{ __('Submit for verification') }}</button>
                                @endunless
                            </div>
                        </div>
                    </div>
                @endunless
            </div>

            <div class="col-xl-6 order-1 order-xl-2">
                <div class="emca-design-preview mb-4 sticky-top" style="top: 1rem; z-index: 2;">
                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-2">
                        <p class="text-body small mb-0"><i class="fi fi-rr-eye me-1"></i> {{ __('Live preview — drag text to place or resize it. Guests see the same layout.') }}</p>
                        <button type="submit" class="btn btn-sm btn-primary" name="intent" value="draft"><i class="fi fi-rr-disk me-1"></i> {{ __('Save') }}</button>
                    </div>
                    <x-invitation-card
                        data-designer-preview
                        data-preview-placeholders="1"
                        @class(['is-editing' => ! auth()->user()->isLead()])
                        :design="$design"
                        :kicker="$event->cardKicker()"
                        :title="$event->title"
                        :hosts="$event->hostsLabel()"
                        :headline="$event->cardHeadline()"
                        :when="$when"
                        :venue="$event->venue"
                        :message="$event->cardMessage()"
                        :dress-code="$event->dress_code"
                        :dress-code-colors="$event->dress_code_colors ?? []"
                        :lines="$event->weddingCardLines()"
                        placeholders
                        serial="JP-0001"
                    />
                </div>
            </div>
        </div>
    </form>
    <form id="delete-event-form" class="d-none" method="POST" action="{{ route('events.destroy', $event) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this event and its guest list?')) }})">
        @csrf
        @method('DELETE')
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-card-designer]');
            const preview = document.querySelector('[data-designer-preview]');

            if (!form || !preview) {
                return;
            }

            const templates = @json($templateData);
            const ownBackground = @json($ownBackgroundUrl);
            const ownCanvaArtwork = @json(filled($custom['canva_design_id'] ?? null));
            const ownPortrait = @json($ownPortraitUrl);
            const fallbackHeadline = @json(__('You are invited'));
            const dressPrefix = @json(__('Dress: :code', ['code' => '__CODE__']));
            const placeholderCopy = {
                title: @json(__('Event title')),
                when: @json(__('Your date and time')),
                venue: @json(__('Your venue')),
                message: @json(__('Message on the card')),
                hosts: @json(__('Your names here')),
            };
            const usesPlaceholders = preview.dataset.previewPlaceholders === '1';
            const layouts = @json(collect($layouts)->map->value->values());
            const defaults = @json(\App\Support\CardTextSlots::defaults());
            const slotsInput = form.querySelector('[data-designer-slots]');
            const slotKey = form.querySelector('[data-designer-slot-key]');
            const slotTop = form.querySelector('[data-designer-slot-top]');
            const slotLeft = form.querySelector('[data-designer-slot-left]');
            const slotWidth = form.querySelector('[data-designer-slot-width]');
            const slotHeight = form.querySelector('[data-designer-slot-height]');
            const slotAlign = form.querySelector('[data-designer-slot-align]');
            const canPlace = Boolean(slotsInput);
            let uploadedBackground = null;
            let uploadedPortrait = null;
            let slots = (() => {
                if (!slotsInput) {
                    return { ...defaults };
                }

                try {
                    return { ...defaults, ...JSON.parse(slotsInput.value || '{}') };
                } catch (error) {
                    return { ...defaults };
                }
            })();
            let activeKey = slotKey?.value || 'headline';
            let slotBindings = null;

            const field = (name) => form.querySelector(`[name="${name}"]`);
            const checked = (name) => form.querySelector(`[name="${name}"]:checked`);
            const currentTemplate = () => templates[checked('invitation_template_id')?.value ?? ''] ?? templates[''];
            const previewField = (name) => preview.querySelector(`[data-card-field="${name}"]`);
            const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
            const round = (value) => Math.round(value * 2) / 2;

            const writeSlots = () => {
                if (slotsInput) {
                    slotsInput.value = JSON.stringify(slots);
                }
            };

            const applySlotStyles = () => {
                if (!canPlace) {
                    return;
                }

                preview.classList.add('jp-card--placed', 'is-editing');
                [...preview.classList].filter((name) => name === 'jp-card--scene' || name.startsWith('jp-card--scene-')).forEach((name) => preview.classList.remove(name));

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

            const backgroundUrl = () => {
                if (uploadedBackground) {
                    return uploadedBackground;
                }

                const removeOwn = form.querySelector('[data-designer-remove-background]')?.checked;

                if (ownBackground && !removeOwn) {
                    return ownBackground;
                }

                if (form.querySelector('[data-designer-hide-template-background]')?.checked) {
                    return null;
                }

                return currentTemplate().background_url;
            };

            const portraitUrl = () => {
                if (uploadedPortrait) {
                    return uploadedPortrait;
                }

                if (form.querySelector('[data-designer-remove-portrait]')?.checked) {
                    return currentTemplate().portrait_url;
                }

                return ownPortrait || currentTemplate().portrait_url;
            };

            const applyPortrait = (template) => {
                const photo = preview.querySelector('[data-card-photo]');
                const background = backgroundUrl();
                const usingTemplateArt = background === template.background_url;
                const slot = usingTemplateArt ? template.portrait_slot : null;
                const url = slot ? portraitUrl() : null;
                const show = Boolean(slot && url);

                preview.classList.toggle('jp-card--has-photo', show);

                if (!canPlace) {
                    [...preview.classList].filter((name) => name === 'jp-card--scene' || name.startsWith('jp-card--scene-')).forEach((name) => preview.classList.remove(name));

                    if (ownBackground && background === ownBackground && ownCanvaArtwork) {
                        preview.classList.add('jp-card--scene', 'jp-card--scene-canva');
                    } else if (usingTemplateArt && template.scene) {
                        preview.classList.add('jp-card--scene', `jp-card--scene-${template.scene}`);
                    }
                }

                if (!photo) {
                    return;
                }

                photo.hidden = !show;
                photo.classList.remove('jp-card__photo--arch', 'jp-card__photo--circle', 'jp-card__photo--frame');
                photo.classList.add(`jp-card__photo--${slot?.shape || 'frame'}`);
                ['top', 'left', 'width', 'height', 'radius', 'clip'].forEach((key) => {
                    const value = slot?.box?.[key];

                    if (value) {
                        photo.style.setProperty(`--photo-${key}`, value);
                    } else {
                        photo.style.removeProperty(`--photo-${key}`);
                    }
                });

                if (slot?.box?.copy) {
                    preview.style.setProperty('--photo-copy', slot.box.copy);
                } else {
                    preview.style.removeProperty('--photo-copy');
                }

                if (show) {
                    photo.src = url;
                }
            };

            const render = () => {
                const template = currentTemplate();
                const font = field('font')?.selectedOptions[0];
                const layout = checked('layout')?.value ?? template.layout ?? 'classic';
                const background = backgroundUrl();

                if (field('paper')) {
                    preview.style.setProperty('--jp-paper', field('paper').value);
                    preview.style.setProperty('--jp-ink', field('ink').value);
                    preview.style.setProperty('--jp-accent', field('accent').value);
                    preview.style.setProperty('--jp-font', font?.dataset.family ?? '');
                }
                preview.style.setProperty('--jp-bg', background ? `url("${background}")` : 'none');
                applyPortrait(template);
                applySlotStyles();

                layouts.forEach((name) => preview.classList.toggle(`jp-card--${name}`, name === layout));

                const typeLabel = form.querySelector('[name="type"]')?.selectedOptions?.[0]?.textContent?.trim() || '';
                previewField('kicker').textContent = field('kicker')?.value.trim() || template.kicker || typeLabel;

                const fillPreview = (name, value) => {
                    const node = previewField(name);

                    if (!node) {
                        return;
                    }

                    const empty = value === '';

                    if (usesPlaceholders && empty && placeholderCopy[name]) {
                        node.textContent = placeholderCopy[name];
                        node.classList.add('jp-card__is-placeholder');
                        node.hidden = false;

                        return;
                    }

                    node.classList.remove('jp-card__is-placeholder');
                    node.textContent = value;
                    node.hidden = empty;
                };

                fillPreview('title', field('title')?.value.trim() || '');

                const orgHost = form.querySelector('[data-organization-host-toggle]')?.checked;
                const hosts = orgHost
                    ? (field('organization_name')?.value.trim() || '')
                    : [field('host_name')?.value.trim(), field('partner_name')?.value.trim()].filter(Boolean).join(' & ');
                fillPreview('hosts', hosts);

                const whenInput = field('event_date')?.value;
                let whenText = '';

                if (whenInput) {
                    const whenDate = new Date(whenInput);
                    whenText = Number.isNaN(whenDate.getTime())
                        ? whenInput
                        : whenDate.toLocaleString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: 'numeric', minute: '2-digit' });
                }

                fillPreview('when', whenText);
                fillPreview('venue', field('venue')?.value.trim() || '');

                previewField('headline').textContent = field('headline')?.value.trim() || template.headline || fallbackHeadline;

                fillPreview('message', field('message')?.value.trim() || template.message || '');

                const dress = field('dress_code')?.value.trim() || '';
                previewField('dress_code').textContent = dress ? dressPrefix.replace('__CODE__', dress) : '';
                previewField('dress_code').hidden = dress === '';
            };

            const applyTemplateLook = () => {
                const template = currentTemplate();

                if (field('paper')) {
                    field('paper').value = template.paper;
                    field('ink').value = template.ink;
                    field('accent').value = template.accent;
                    field('font').value = template.font;
                }
                form.querySelectorAll('[name="layout"]').forEach((radio) => {
                    radio.checked = radio.value === template.layout;
                });

                if (canPlace) {
                    slots = { ...defaults, ...(template.text_slots || {}) };
                    writeSlots();
                    syncTools();
                }

                render();
            };

            form.querySelectorAll('[name="invitation_template_id"]').forEach((radio) => {
                radio.addEventListener('change', applyTemplateLook);
            });

            form.querySelector('[data-designer-reset]')?.addEventListener('click', applyTemplateLook);

            form.querySelector('[data-template-search]')?.addEventListener('input', (event) => {
                const term = event.target.value.trim().toLowerCase();
                const more = document.getElementById('design-template-more');
                const moreButton = form.querySelector('[aria-controls="design-template-more"]');

                if (more && moreButton) {
                    moreButton.hidden = term !== '';
                    more.hidden = term === '' && moreButton.getAttribute('aria-expanded') !== 'true';
                }

                form.querySelectorAll('[data-template-choice]').forEach((choice) => {
                    const name = choice.dataset.templateName ?? '';
                    choice.hidden = term !== '' && !name.includes(term);
                });
            });

            form.querySelector('[data-designer-background]')?.addEventListener('change', (event) => {
                const file = event.target.files?.[0];

                if (uploadedBackground) {
                    URL.revokeObjectURL(uploadedBackground);
                }

                uploadedBackground = file ? URL.createObjectURL(file) : null;
                render();
            });

            form.querySelector('[data-designer-portrait]')?.addEventListener('change', (event) => {
                const file = event.target.files?.[0];

                if (uploadedPortrait) {
                    URL.revokeObjectURL(uploadedPortrait);
                }

                uploadedPortrait = file ? URL.createObjectURL(file) : null;
                render();
            });

            if (canPlace) {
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
                form.querySelector('[data-designer-reset-slots]')?.addEventListener('click', () => {
                    slots = { ...defaults, ...(currentTemplate().text_slots || {}) };
                    writeSlots();
                    selectSlot(activeKey);
                    render();
                });

                writeSlots();
                syncTools();
            }

            form.addEventListener('input', render);
            form.addEventListener('change', render);
            render();
        })();
    </script>
@endpush
