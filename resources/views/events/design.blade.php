@extends('layouts.dashboard')

@section('title', __('Edit invitation'))
@section('heading', __('Edit invitation'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }} · {{ __('Event details, card look and text positions in one place.') }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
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
    $ownIntroVideoUrl = $event->introVideoUrl();
    $selectedTemplateId = (string) old('invitation_template_id', $event->invitation_template_id ?? '');
    $selectedTemplate = $templates->first(fn ($template): bool => (string) $template->id === $selectedTemplateId);
    $previewWording = \App\Support\CategoryCardWording::for($event->type?->slug);
    $categoryWordingMap = \App\Support\CategoryCardWording::mapFor($types);
    $pickerVars = [
        'inputId' => fn (string $name): string => 'invite-'.$name,
        'invalid' => fn (string $name): string => $errors->has($name) ? ' is-invalid' : '',
        'errorBag' => 'default',
        'templates' => $templates,
        'selectedTemplateId' => $selectedTemplateId,
        'selectedTemplateName' => $selectedTemplate?->name ?? '',
        'confirmTemplateChange' => false,
    ];
    $json = fn (mixed $value): string => json_encode($value, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
@endphp

@section('content')
    <style>
        /* Same live card frame as the New event window; the pane only needs its own height here. */
        #emcaDesignForm .emca-create-event-preview-pane {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-width: 0;
            height: min(34rem, 80vh);
        }

        @media (max-width: 1199.98px) {
            #emcaDesignForm .emca-create-event-preview-pane {
                height: min(70vw, 22rem);
                min-height: 14rem;
            }
        }

        @media (max-width: 575.98px) {
            #emcaDesignForm .emca-create-event-preview-pane {
                height: min(78vw, 18rem);
                min-height: 12.5rem;
            }

            #emcaDesignForm .emca-create-preview-toolbar {
                gap: 0.35rem;
            }
        }

        @media (min-width: 1200px) {
            #emcaDesignForm .emca-design-live {
                position: sticky;
                top: 90px;
                z-index: 2;
            }

            #emcaDesignForm .emca-create-event-preview-pane {
                height: min(calc(100vh - 9rem), 50rem);
            }
        }
    </style>
    <form
        method="POST"
        action="{{ route('events.design.update', $event) }}"
        enctype="multipart/form-data"
        id="emcaDesignForm"
        autocomplete="off"
        data-card-designer
        data-event-form
        data-event-field-prefix="invite-"
        data-template-change-confirm="{{ __('Switch card? Custom colours, layout, and text positions on this invitation will be replaced by the new card.') }}"
        data-preview-slot-defaults="{{ $json(\App\Support\CardTextSlots::defaults()) }}"
        data-category-wording="{{ $json((object) $categoryWordingMap) }}"
        data-preview-bride-family="{{ __('Bride’s family: :name', ['name' => '__VALUE__']) }}"
        data-preview-groom-family="{{ __('Groom’s family: :name', ['name' => '__VALUE__']) }}"
        data-preview-vows="{{ __('Vows at :place', ['place' => '__VALUE__']) }}"
        data-preview-arrive="{{ __('Arrive by :time', ['time' => '__VALUE__']) }}"
        data-preview-hosted-by="{{ __('Hosted by :names', ['names' => '__VALUE__']) }}"
        @if ($event->hasCustomCardDesign()) data-has-custom-design="1" @endif
    >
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
                        <small class="text-body">{{ __('Pick a catalog card or one of your Canva cards. Catalog masters stay untouched — colours, art, and text positions you save here belong to this event only.') }}</small>
                    </div>
                    <div class="card-body">
                        @include('events.partials.fields.template-picker', $pickerVars)
                        <a href="{{ route('template-library.index', ['event' => $event]) }}" class="btn btn-sm btn-light">
                            <i class="fi fi-rr-palette me-1" aria-hidden="true"></i> {{ __('Browse all cards') }}
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Artwork') }}</h2>
                        <small class="text-body">{{ __('Edit this event’s Canva card, bring the picture back, or pick one of your saved Canva templates.') }}</small>
                    </div>
                    <div class="card-body d-flex flex-wrap gap-2">
                        @if (auth()->user()->isLead())
                            <button type="button" class="btn btn-light" disabled><i class="fi fi-rr-palette me-1" aria-hidden="true"></i>{{ __('Open Canva') }}</button>
                        @else
                            <a href="{{ route('canva.event', $event) }}" class="btn btn-primary" data-emca-canva-open><i class="fi fi-rr-palette me-1" aria-hidden="true"></i>{{ __('Edit card in Canva') }}</a>
                            @if (filled($event->card_design['canva_design_id'] ?? null) || filled($event->template?->canva_design_id))
                                <form method="POST" action="{{ route('canva.event.import', $event) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-light"><i class="fi fi-rr-download me-1" aria-hidden="true"></i>{{ __('Bring picture back') }}</button>
                                </form>
                            @endif
                            <a href="{{ route('template-library.index', ['event' => $event, 'mine' => 1]) }}" class="btn btn-light"><i class="fi fi-rr-apps me-1" aria-hidden="true"></i>{{ __('Pick from my templates') }}</a>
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

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title h6 mb-1">{{ __('Intro video') }}</h2>
                        <small class="text-body">{{ __('Optional. A short real-life clip (about 5–15 seconds) with your music. Plays after the envelope opens. MP4 or WEBM up to 20 MB.') }}</small>
                    </div>
                    <div class="card-body">
                        @if ($ownIntroVideoUrl)
                            <div class="mb-3">
                                <video class="w-100 rounded-2 border" style="max-height: 12rem; background: #111;" src="{{ $ownIntroVideoUrl }}" controls playsinline preload="metadata"></video>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="design-remove-intro-video" name="remove_intro_video" value="1">
                                    <label class="form-check-label" for="design-remove-intro-video">{{ __('Remove intro video') }}</label>
                                </div>
                            </div>
                        @endif
                        <input type="file" class="form-control @error('intro_video') is-invalid @enderror" name="intro_video" accept="video/mp4,video/webm,video/quicktime">
                        @error('intro_video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                @endif

                @unless (auth()->user()->isLead())
                    @php
                        $slotsValue = old('text_slots', $textSlots);
                        $slotsValue = is_string($slotsValue) ? $slotsValue : json_encode($slotsValue);
                    @endphp
                    {{-- Text blocks are moved by dragging them on the live preview; the saved positions travel in this hidden field. --}}
                    <input type="hidden" name="text_slots" value="{{ $slotsValue }}" data-designer-slots>
                    @error('text_slots')<div class="invalid-feedback d-block mb-3">{{ $message }}</div>@enderror
                @endunless

                <div class="card">
                    <div class="card-footer d-flex flex-wrap gap-2 justify-content-between">
                        <button type="submit" form="delete-event-form" class="btn btn-outline-danger"><i class="fi fi-rr-trash me-1" aria-hidden="true"></i>{{ __('Delete event') }}</button>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('events.show', $event) }}" class="btn btn-light"><i class="fi fi-rr-cross me-1" aria-hidden="true"></i>{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-light" name="intent" value="draft"><i class="fi fi-rr-disk me-1" aria-hidden="true"></i>{{ __('Save draft') }}</button>
                            @unless (auth()->user()->isLead())
                                <button type="submit" class="btn btn-primary" name="intent" value="submit"><i class="fi fi-rr-check me-1" aria-hidden="true"></i>{{ __('Publish') }}</button>
                            @endunless
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 order-1 order-xl-2">
                <div class="emca-design-live mb-4">
                    <p class="text-body small mb-2"><i class="fi fi-rr-eye me-1"></i> {{ __('Live preview — drag text to place or resize it. Guests see the same layout.') }}</p>
                    @unless (auth()->user()->isLead())
                        <div class="alert alert-warning small py-2 mb-2 d-none" role="status" aria-live="polite" data-designer-overlap-notice>
                            <i class="fi fi-rr-info me-1"></i> {{ __('Some text on this card overlapped, so the positions were set to the standard layout, the same as a new event. Save to keep it.') }}
                        </div>
                    @endunless
                    <x-live-card-preview>
                        <x-invitation-card
                            data-designer-preview
                            data-preview-placeholders="1"
                            @class(['emca-create-event-preview', 'is-editing' => ! auth()->user()->isLead()])
                            :design="$design"
                            :category-slug="$event->type?->slug"
                            :kicker="$event->cardKicker()"
                            :hosted-by="$event->cardHostedBy()"
                            :title="$event->title"
                            :hosts="$event->cardHostsLabel()"
                            :invite-line="$event->invite_line"
                            :guest-title-line="$event->guest_title_line"
                            :headline="$event->cardHeadline()"
                            :when="$when"
                            :venue="$event->venue"
                            :message="$event->cardMessage()"
                            :closing-line="$event->closing_line"
                            :contact-line="$event->contact_line"
                            :dress-code="$event->dress_code"
                            :dress-code-colors="$event->dress_code_colors ?? []"
                            :lines="$event->weddingCardLines()"
                            placeholders
                        />
                        <x-slot:actions>
                            @unless (auth()->user()->isLead())
                                <button type="button" class="btn btn-sm btn-light" data-designer-reset-slots><i class="fi fi-rr-rotate-left me-1" aria-hidden="true"></i>{{ __('Reset positions') }}</button>
                            @endunless
                            <button type="submit" class="btn btn-sm btn-primary" name="intent" value="draft"><i class="fi fi-rr-disk me-1"></i> {{ __('Save') }}</button>
                        </x-slot:actions>
                    </x-live-card-preview>
                </div>
            </div>
        </div>
    </form>
    @php($archiveOnDelete = $event->archivesInsteadOfDeleting())
    <form
        id="delete-event-form"
        class="d-none"
        method="POST"
        action="{{ route('events.destroy', $event) }}"
        data-emca-confirm-title="{{ $archiveOnDelete ? __('Archive this event?') : __('Delete this event?') }}"
        data-emca-confirm-ok="{{ $archiveOnDelete ? __('Yes, archive') : __('Yes, delete') }}"
        data-emca-confirm="{{ $archiveOnDelete
            ? __('Archive this event? Guest records stay, but invitation and door links stop working. Delete again later to remove it for good.')
            : __('Delete this event and its guest list?') }}"
    >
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
            const hostedByPattern = @json(__('Hosted by :names', ['names' => '__VALUE__']));
            const dressPrefix = @json(__('Dress: :code', ['code' => '__CODE__']));
            const categoryWording = @json((object) $categoryWordingMap);
            const placeholderCopy = {
                title: @json($previewWording['title']),
                when: @json(__('Your date and time')),
                venue: @json($previewWording['venue']),
                message: @json($previewWording['message']),
                hosts: @json($previewWording['hosts_line'] ?: __('Your names here')),
                kicker: @json($previewWording['kicker']),
                invite_line: @json($previewWording['invite_line']),
                guest_title_line: @json($previewWording['guest_title_line']),
                closing_line: @json($previewWording['closing_line']),
                contact_line: @json($previewWording['contact_line']),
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

                fillPreview('kicker', field('kicker')?.value.trim() || '');
                fillPreview('title', field('title')?.value.trim() || '');

                // Same rule as the saved card and New event: the event title is printed only on classic scene artwork that is not placed.
                const titleNode = previewField('title');

                if (titleNode) {
                    const printsTitle = preview.classList.contains('jp-card--scene') && !preview.classList.contains('jp-card--placed');

                    titleNode.hidden = !printsTitle || titleNode.textContent.trim() === '';
                }

                const orgHost = form.querySelector('[data-organization-host-toggle]')?.checked;
                const hosts = field('hosts_line')?.value.trim() || (field('show_hosted_by')?.checked ? '' : orgHost
                    ? (field('organization_name')?.value.trim() || '')
                    : [field('host_name')?.value.trim(), field('partner_name')?.value.trim()].filter(Boolean).join(' & '));
                fillPreview('hosts', hosts);

                const hostedByNode = previewField('hosted_by');

                if (hostedByNode) {
                    const hostedNames = [
                        orgHost ? field('organization_name')?.value.trim() : field('host_name')?.value.trim(),
                        field('partner_name')?.value.trim(),
                    ].filter(Boolean).join(' & ');
                    const showHostedBy = Boolean(field('show_hosted_by')?.checked)
                        && hostedNames !== ''
                        && hostedNames.toLowerCase() !== hosts.toLowerCase();

                    hostedByNode.textContent = showHostedBy ? hostedByPattern.replace('__VALUE__', hostedNames) : '';
                    hostedByNode.hidden = ! showHostedBy;
                }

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

                ['invite_line', 'guest_title_line', 'closing_line', 'contact_line'].forEach((name) => {
                    fillPreview(name, field(name)?.value.trim() || '');
                });

                const dress = field('dress_code')?.value.trim() || '';
                previewField('dress_code').textContent = dress ? dressPrefix.replace('__CODE__', dress) : '';
                previewField('dress_code').hidden = dress === '';

                const linesHost = preview.querySelector('[data-card-lines]');

                if (linesHost) {
                    const lines = [];

                    if (field('type')?.value === 'wedding') {
                        // Skip names the card already prints in the hosts, headline or title lines.
                        const printed = [hosts, field('headline')?.value.trim(), field('guest_title_line')?.value.trim()]
                            .filter(Boolean)
                            .join(' ')
                            .toLowerCase();
                        const unprinted = (value) => value && ! printed.includes(value.toLowerCase());
                        const pattern = (name, text) => {
                            const value = field(name)?.value.trim() || '';

                            return value ? text.replace('__VALUE__', value) : '';
                        };
                        const couple = [field('bride_name')?.value.trim(), field('groom_name')?.value.trim()].filter(Boolean).join(' & ');

                        if (unprinted(couple)) {
                            lines.push(couple);
                        }

                        [
                            unprinted(field('bride_family')?.value.trim()) ? pattern('bride_family', form.dataset.previewBrideFamily || '') : '',
                            unprinted(field('groom_family')?.value.trim()) ? pattern('groom_family', form.dataset.previewGroomFamily || '') : '',
                            pattern('ceremony_place', form.dataset.previewVows || ''),
                            pattern('arrive_by', form.dataset.previewArrive || ''),
                        ].filter(Boolean).forEach((line) => lines.push(line));
                    }

                    linesHost.replaceChildren(...lines.map((text) => {
                        const line = document.createElement('p');
                        line.textContent = text;

                        return line;
                    }));
                }

                const colorHost = previewField('dress_code_colors');

                if (colorHost) {
                    const colors = [...form.querySelectorAll('[data-dress-code-color-input]')]
                        .map((input) => input.value)
                        .filter((color) => /^#[0-9a-f]{6}$/i.test(color));

                    colorHost.replaceChildren(...colors.map((color) => {
                        const swatch = document.createElement('span');
                        swatch.className = 'jp-card__color-swatch';
                        swatch.style.backgroundColor = color;
                        swatch.title = color;
                        swatch.setAttribute('aria-label', color);

                        return swatch;
                    }));
                    colorHost.hidden = colors.length === 0;
                }
            };

            const applyCategoryWording = () => {
                const wording = categoryWording[field('type')?.value ?? ''];

                if (!wording) {
                    return;
                }

                placeholderCopy.title = wording.title || placeholderCopy.title;
                placeholderCopy.venue = wording.venue || placeholderCopy.venue;
                placeholderCopy.kicker = wording.kicker || placeholderCopy.kicker;
                placeholderCopy.hosts = wording.hosts_line || placeholderCopy.hosts;

                ['invite_line', 'guest_title_line', 'message', 'closing_line', 'contact_line'].forEach((key) => {
                    placeholderCopy[key] = wording[key] || '';
                });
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

            let previousTemplateId = checked('invitation_template_id')?.value ?? '';
            let designDirty = form.dataset.hasCustomDesign === '1';
            const templateChangeMessage = form.dataset.templateChangeConfirm
                || 'Switch card? Custom colours, layout, and text positions on this invitation will be replaced by the new card.';

            form.addEventListener('input', (event) => {
                if (event.target instanceof HTMLElement && event.target.matches('[name="invitation_template_id"], [data-template-select-search]')) {
                    return;
                }

                designDirty = true;
            });

            let resumingTemplateChange = false;

            form.querySelectorAll('[name="invitation_template_id"]').forEach((radio) => {
                radio.addEventListener('change', async (event) => {
                    if (resumingTemplateChange) {
                        return;
                    }

                    const nextId = event.target instanceof HTMLInputElement ? event.target.value : '';
                    const field = event.target;
                    let answeredByHost = false;

                    if (designDirty && nextId !== previousTemplateId) {
                        // Hold the change back from the form's own listeners until the host has answered.
                        event.stopPropagation();

                        if (! await window.emcaConfirm({ text: templateChangeMessage })) {
                            const previous = form.querySelector(`[name="invitation_template_id"][value="${previousTemplateId}"]`);

                            if (previous instanceof HTMLInputElement) {
                                previous.checked = true;
                            } else if (nextId !== '') {
                                field.checked = false;
                            }

                            return;
                        }

                        answeredByHost = true;
                    }

                    previousTemplateId = nextId;
                    designDirty = false;
                    applyTemplateLook();

                    if (answeredByHost) {
                        // Let the template list (search box, menu) hear about the change that was held back.
                        resumingTemplateChange = true;
                        field.dispatchEvent(new Event('change', { bubbles: true }));
                        resumingTemplateChange = false;
                    }
                });
            });

            form.querySelector('[data-designer-reset]')?.addEventListener('click', () => {
                designDirty = false;
                applyTemplateLook();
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

                const overlapNotice = document.querySelector('[data-designer-overlap-notice]');
                const countOverlaps = () => {
                    const boxes = [...preview.querySelectorAll('[data-card-slot], [data-card-footer]')]
                        .filter((node) => node.offsetParent !== null && node.textContent.trim() !== '')
                        .map((node) => node.getBoundingClientRect());

                    return boxes.reduce((total, a, i) => total + boxes.slice(i + 1).filter((b) => (
                        Math.min(a.right, b.right) - Math.max(a.left, b.left) > 2
                        && Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top) > 2
                    )).length, 0);
                };

                window.setTimeout(() => {
                    const savedSlots = slots;
                    const savedOverlaps = countOverlaps();

                    if (savedOverlaps === 0) {
                        return;
                    }

                    slots = { ...defaults, ...(currentTemplate().text_slots || {}) };
                    applySlotStyles();

                    if (countOverlaps() >= savedOverlaps) {
                        slots = savedSlots;
                        applySlotStyles();

                        return;
                    }

                    writeSlots();
                    overlapNotice?.classList.remove('d-none');
                }, 600);
            }

            form.addEventListener('input', render);
            form.addEventListener('change', (event) => {
                if (event.target instanceof HTMLElement && event.target.matches('[name="type"]')) {
                    applyCategoryWording();
                }
            });
            form.addEventListener('change', render);
            applyCategoryWording();
            render();
        })();
    </script>
@endpush
