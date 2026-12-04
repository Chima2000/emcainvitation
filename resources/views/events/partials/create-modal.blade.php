@php
    $openCreateEventModal = request()->boolean('new') || $errors->getBag('createEvent')->any();
    $restoreCreateInput = $errors->getBag('createEvent')->any();
    $previewTemplateId = $restoreCreateInput ? old('invitation_template_id', $selectedTemplate ?? '') : ($selectedTemplate ?? '');
    $previewTemplate = $templates->firstWhere('id', (int) $previewTemplateId);
    $previewDesign = $previewTemplate?->design() ?? \App\Models\InvitationTemplate::defaultDesign();
    $previewType = $types->firstWhere('slug', $restoreCreateInput ? old('type') : null) ?? $types->first();
    $previewWording = \App\Support\CategoryCardWording::for($previewType?->slug);
    $categoryWordingMap = \App\Support\CategoryCardWording::mapFor($types);
    $previewOrganization = $restoreCreateInput && (bool) old('host_name_is_organization', false);
    $previewHost = $previewOrganization ? old('organization_name', '') : auth()->user()->name;
    $previewPartner = $restoreCreateInput ? old('partner_name') : null;
    $previewHosts = $previewHost.($previewPartner ? ' & '.$previewPartner : '');
    $previewDressCodeColors = $restoreCreateInput ? old('dress_code_colors', []) : [];
    $previewDressCodeColors = is_array($previewDressCodeColors) ? $previewDressCodeColors : [];
    $previewTemplates = $templates->mapWithKeys(fn ($template) => [(string) $template->id => $template->previewPayload()])->all();
    $defaultDesign = \App\Models\InvitationTemplate::defaultDesign();
    $previewDefaultDesign = [
        'paper' => $defaultDesign['paper'],
        'ink' => $defaultDesign['ink'],
        'accent' => $defaultDesign['accent'],
        'fontFamily' => $defaultDesign['font']->family(),
        'layout' => $defaultDesign['layout']->value,
    ];
    $canPlaceText = auth()->user() && ! auth()->user()->isLead();
    $createTextSlots = \App\Support\CardTextSlots::forEditor(
        $previewTemplate?->textSlots()
    );
    $createSlotsValue = old('text_slots', $createTextSlots);
    $createSlotsValue = is_string($createSlotsValue) ? $createSlotsValue : json_encode($createSlotsValue);
    $slotLabels = [
        'kicker' => __('Invitation'),
        'hosts' => __('Hosts'),
        'guest' => __('Guest name'),
        'title' => __('Event title'),
        'details' => __('Date and venue'),
        'message' => __('Message on the card'),
        'headline' => __('Card headline'),
        'footer' => __('Card number / QR'),
    ];
    if ($canPlaceText && is_array($previewDesign)) {
        $previewDesign['text_slots'] = is_string(old('text_slots'))
            ? (\App\Support\CardTextSlots::normalize(json_decode(old('text_slots'), true)) ?? $createTextSlots)
            : $createTextSlots;
    }
@endphp

<style>
        #createEventModal .emca-create-event-dialog {
            --emca-create-event-height: min(94vh, 56rem);
            width: min(96vw, 88rem);
            max-width: min(96vw, 88rem);
            margin: 0.75rem auto;
        }

        #createEventModal .emca-create-event-content {
            height: var(--emca-create-event-height);
            max-height: var(--emca-create-event-height);
            overflow: hidden;
            background: #eceff3;
        }

        #createEventModal .emca-create-event-form-shell {
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 0;
        }

        #createEventModal .emca-create-event-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            padding: 1rem 1.25rem;
        }

        #createEventModal .emca-create-event-layout {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
            gap: 1.5rem;
            height: 100%;
            min-height: 0;
            align-items: stretch;
        }

        #createEventModal .emca-create-event-form {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
            height: 100%;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 18px 40px -28px rgba(15, 23, 42, 0.55);
        }

        #createEventModal .emca-create-event-form__head {
            flex: 0 0 auto;
            padding: 0.95rem 1.05rem 0.8rem;
            border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        }

        #createEventModal .emca-create-event-form-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 1rem 1.05rem;
        }

        /* Right panel = same footprint as left. No chrome. Invitation fills it. */
        #createEventModal .emca-create-event-preview-pane {
            position: relative;
            display: block;
            min-width: 0;
            min-height: 0;
            height: 100%;
            overflow: hidden;
            padding: 0;
            border: 0;
            border-radius: 1rem;
            background: transparent;
            box-shadow: none;
        }

        #createEventModal .emca-create-preview-stage {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        #createEventModal .emca-create-preview-fit {
            position: relative;
            overflow: hidden;
        }

        #createEventModal .emca-create-preview-scaler {
            transform-origin: top left;
        }

        #createEventModal .emca-create-event-preview {
            width: 360px;
            margin: 0;
            border-radius: 0.85rem;
            box-shadow: 0 24px 50px -22px rgba(15, 23, 42, 0.6);
        }

        #createEventModal .emca-create-event-preview:not(.jp-card--scene):not(.jp-card--placed),
        #createEventModal .emca-create-event-preview:not(.jp-card--scene):not(.jp-card--placed) .jp-card__body {
            min-height: 34rem;
        }

        #createEventModal .modal-header,
        #createEventModal .modal-footer {
            background: #fff;
        }

        @media (max-width: 767.98px) {
            #createEventModal .emca-create-event-dialog,
            #createEventModal .emca-create-event-content,
            #createEventModal .emca-create-event-form-shell {
                width: auto;
                max-width: none;
                height: auto;
                max-height: none;
            }

            #createEventModal .emca-create-event-body {
                overflow: visible;
            }

            #createEventModal .emca-create-event-layout {
                grid-template-columns: 1fr !important;
                height: auto;
            }

            #createEventModal .emca-create-event-form,
            #createEventModal .emca-create-event-preview-pane {
                height: auto;
                min-height: 28rem;
            }

            #createEventModal .emca-create-preview-stage {
                position: relative;
                min-height: 28rem;
            }
        }
</style>

<div class="modal fade" id="createEventModal" tabindex="-1" aria-labelledby="createEventModalLabel" aria-hidden="true" @if ($openCreateEventModal) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered emca-create-event-dialog">
        <div class="modal-content emca-create-event-content">
            <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" autocomplete="off" class="emca-create-event-form-shell" data-event-form data-event-preview-form data-multistep data-event-draft data-event-draft-key="emca-event-create-draft" data-start-step="1"
                data-preview-templates="{{ json_encode((object) $previewTemplates, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-default="{{ json_encode($previewDefaultDesign, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-slot-defaults="{{ json_encode(\App\Support\CardTextSlots::defaults(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-invite-headline="{{ $previewWording['headline'] }}"
                data-preview-dress-prefix="{{ __('Dress') }}"
                data-preview-bride-family="{{ __('Bride’s family: :name', ['name' => '__VALUE__']) }}"
                data-preview-groom-family="{{ __('Groom’s family: :name', ['name' => '__VALUE__']) }}"
                data-preview-vows="{{ __('Vows at :place', ['place' => '__VALUE__']) }}"
                data-preview-arrive="{{ __('Arrive by :time', ['time' => '__VALUE__']) }}"
                data-category-wording="{{ json_encode((object) $categoryWordingMap, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                data-preview-placeholder-title="{{ $previewWording['title'] }}"
                data-preview-placeholder-when="{{ __('Your date and time') }}"
                data-preview-placeholder-venue="{{ $previewWording['venue'] }}"
                data-preview-placeholder-message="{{ $previewWording['message'] }}"
                data-preview-placeholder-guest="{{ __('A guest\'s name') }}"
                data-preview-placeholder-hosts="{{ __('Your names here') }}"
                data-preview-placeholder-invite="{{ $previewWording['invite_line'] }}"
                data-preview-placeholder-guest-titles="{{ $previewWording['guest_title_line'] }}"
                data-preview-placeholder-closing="{{ $previewWording['closing_line'] }}"
                data-preview-placeholder-contact="{{ $previewWording['contact_line'] }}"
                data-preview-placeholder-kicker="{{ $previewWording['kicker'] }}"
                data-preview-placeholder-headline="{{ $previewWording['headline'] }}"
                data-preview-placeholder-dress="{{ $previewWording['dress_code'] }}"
                data-event-field-prefix="create-event-">
                @csrf
                <div class="modal-header py-3">
                    <div class="w-100 pe-4">
                        <h5 class="modal-title mb-2" id="createEventModalLabel">{{ __('New event') }}</h5>
                        <div class="d-flex flex-wrap gap-2 emca-create-event-steps" aria-label="{{ __('New event steps') }}">
                            <button type="button" class="badge bg-primary border-0 is-active" data-step-indicator="1" data-step-jump="1">{{ __('1. Event info') }}</button>
                            <button type="button" class="badge bg-light text-dark border" data-step-indicator="2" data-step-jump="2">{{ __('2. Template') }}</button>
                            <button type="button" class="badge bg-light text-dark border" data-step-indicator="3" data-step-jump="3">{{ __('3. Guests') }}</button>
                            <button type="button" class="badge bg-light text-dark border" data-step-indicator="4" data-step-jump="4">{{ __('4. RSVP') }}</button>
                            <button type="button" class="badge bg-light text-dark border" data-step-indicator="5" data-step-jump="5">{{ __('5. Preview') }}</button>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>

                <div class="modal-body emca-create-event-body">
                    <div class="emca-create-event-layout">
                        <section class="emca-create-event-form" aria-label="{{ __('Host details') }}">
                            <div class="emca-create-event-form__head">
                                <h2 class="h6 mb-0">{{ __('Host details') }}</h2>
                                <p class="small text-body-secondary mb-0 mt-1">{{ __('Type here step by step. Save a draft anytime and continue later.') }}</p>
                            </div>
                            <div class="emca-create-event-form-scroll">
                                @include('events.partials.fields', [
                                    'fieldId' => 'create-event-',
                                    'errorBag' => 'createEvent',
                                    'event' => null,
                                    'wizard' => true,
                                    'packages' => $packages ?? collect(),
                                ])

                                @if ($canPlaceText)
                                    <div class="border-top pt-3 mt-3" data-create-slot-tools>
                                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-2">
                                            <h3 class="h6 mb-0">{{ __('Text positions') }}</h3>
                                            <button type="button" class="btn btn-sm btn-light" data-create-reset-slots>{{ __('Reset positions') }}</button>
                                        </div>
                                        <p class="small text-body-secondary mb-3">{{ __('Drag blocks on the live preview, or fine-tune the numbers here.') }}</p>
                                        <input type="hidden" name="text_slots" value="{{ $createSlotsValue }}" data-create-slots>
                                        <div class="mb-3">
                                            <label class="form-label" for="create-slot-key">{{ __('Text block') }}</label>
                                            <select class="form-select" id="create-slot-key" data-create-slot-key>
                                                @foreach ($slotLabels as $key => $label)
                                                    <option value="{{ $key }}">{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-6 col-md-3">
                                                <label class="form-label" for="create-slot-top">{{ __('Top %') }}</label>
                                                <input type="number" class="form-control" id="create-slot-top" min="0" max="100" step="0.5" data-create-slot-top>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label" for="create-slot-left">{{ __('Left %') }}</label>
                                                <input type="number" class="form-control" id="create-slot-left" min="0" max="100" step="0.5" data-create-slot-left>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label" for="create-slot-width">{{ __('Width %') }}</label>
                                                <input type="number" class="form-control" id="create-slot-width" min="10" max="100" step="0.5" data-create-slot-width>
                                            </div>
                                            <div class="col-6 col-md-3">
                                                <label class="form-label" for="create-slot-height">{{ __('Height %') }}</label>
                                                <input type="number" class="form-control" id="create-slot-height" min="4" max="100" step="0.5" data-create-slot-height placeholder="{{ __('Auto') }}">
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <label class="form-label" for="create-slot-align">{{ __('Align') }}</label>
                                            <select class="form-select" id="create-slot-align" data-create-slot-align>
                                                <option value="left">{{ __('Left') }}</option>
                                                <option value="center">{{ __('Center') }}</option>
                                                <option value="right">{{ __('Right') }}</option>
                                            </select>
                                        </div>
                                        @error('text_slots', 'createEvent')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
                                    </div>
                                @endif
                            </div>
                        </section>

                        <aside class="emca-create-event-preview-pane" aria-label="{{ __('Live invitation preview') }}">
                            <div class="emca-create-preview-stage" data-preview-stage>
                                <div class="emca-create-preview-fit" data-preview-fit>
                                    <div class="emca-create-preview-scaler" data-preview-scaler>
                                        <x-invitation-card
                                            :design="$previewDesign"
                                            :category-slug="$previewType?->slug"
                                            :kicker="$previewTemplate?->category->label() ?? $previewType?->label() ?? __('Invitation')"
                                            :title="$restoreCreateInput ? old('title', '') : ''"
                                            :hosts="$previewHosts"
                                            :invite-line="$restoreCreateInput ? old('invite_line') : null"
                                            :guest-title-line="$restoreCreateInput ? old('guest_title_line') : null"
                                            :headline="$restoreCreateInput ? old('headline', $previewTemplate?->shownHeadline() ?? $previewWording['headline']) : ($previewTemplate?->shownHeadline() ?? $previewWording['headline'])"
                                            :when="''"
                                            :venue="$restoreCreateInput ? old('venue', '') : ''"
                                            :message="$restoreCreateInput ? old('message', $previewTemplate?->shownMessage()) : $previewTemplate?->shownMessage()"
                                            :closing-line="$restoreCreateInput ? old('closing_line') : null"
                                            :contact-line="$restoreCreateInput ? old('contact_line') : null"
                                            :dress-code="$restoreCreateInput ? old('dress_code') : null"
                                            :dress-code-colors="$previewDressCodeColors"
                                            placeholders
                                            @class(['emca-create-event-preview', 'is-editing' => $canPlaceText])
                                            data-preview-card
                                            data-preview-placeholders="1"
                                        />
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>

                <div class="modal-footer d-flex flex-wrap gap-2 justify-content-between">
                    <button type="button" class="btn btn-light waves-effect waves-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <div class="d-flex flex-wrap gap-2 ms-auto">
                        <button type="button" class="btn btn-light" data-step-back hidden>{{ __('Back') }}</button>
                        <button type="button" class="btn btn-secondary" data-step-next>{{ __('Continue') }}</button>
                        <button type="submit" class="btn btn-light" name="intent" value="draft" formnovalidate>{{ __('Save draft') }}</button>
                        <button type="submit" class="btn btn-primary" name="intent" value="submit" data-step-submit hidden>{{ __('Submit for verification') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@pushOnce('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('createEventModal');
            const form = modal?.querySelector('form');
            const stage = modal?.querySelector('[data-preview-stage]');
            const fitBox = modal?.querySelector('[data-preview-fit]');
            const scaler = modal?.querySelector('[data-preview-scaler]');
            const previewCard = modal?.querySelector('[data-preview-card]');
            let fitFrame = 0;

            const fitPreview = () => {
                if (!stage || !fitBox || !scaler || !previewCard) {
                    return;
                }

                const stageWidth = stage.clientWidth;
                const stageHeight = stage.clientHeight;

                if (!stageWidth || !stageHeight) {
                    return;
                }

                // Build at a fixed design size, then scale so the invitation fills the right panel.
                const designWidth = 360;

                scaler.style.transform = 'none';
                scaler.style.width = `${designWidth}px`;
                previewCard.style.width = `${designWidth}px`;
                fitBox.style.width = 'auto';
                fitBox.style.height = 'auto';

                const cardWidth = Math.max(previewCard.offsetWidth, designWidth);
                const cardHeight = previewCard.offsetHeight;

                if (!cardWidth || !cardHeight) {
                    return;
                }

                const scale = Math.min(stageWidth / cardWidth, stageHeight / cardHeight);

                fitBox.style.width = `${cardWidth * scale}px`;
                fitBox.style.height = `${cardHeight * scale}px`;
                scaler.style.width = `${cardWidth}px`;
                scaler.style.transformOrigin = 'top left';
                scaler.style.transform = `scale(${scale})`;
            };

            const scheduleFitPreview = () => {
                cancelAnimationFrame(fitFrame);
                fitFrame = requestAnimationFrame(() => requestAnimationFrame(fitPreview));
            };

            const syncTemplateSearch = () => {
                if (!form) {
                    return;
                }

                const checked = form.querySelector('[name="invitation_template_id"]:checked');
                const choice = checked?.closest('[data-template-choice]');
                const label = choice?.querySelector('span')?.childNodes[0]?.textContent?.trim()
                    || choice?.querySelector('span')?.textContent?.trim()
                    || '';
                const search = form.querySelector('[data-template-select-search]');

                if (search) {
                    search.value = checked?.value ? label : '';
                }
            };

            const refreshPreview = () => {
                syncTemplateSearch();
                form?.querySelector('[data-organization-host-toggle]')?.dispatchEvent(new Event('change'));
                form?.dispatchEvent(new Event('input'));
                form?.dispatchEvent(new Event('change'));
                scheduleFitPreview();
            };

            document.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-bs-target="#createEventModal"]');

                if (!form || !trigger) {
                    return;
                }

                const draftKey = form.dataset.eventDraftKey;
                const keepValues = Boolean(draftKey && window.sessionStorage.getItem(draftKey))
                    || modal?.dataset.emcaOpen === '1';

                if (! keepValues) {
                    form.reset();
                }

                queueMicrotask(refreshPreview);
            }, true);

            form?.addEventListener('input', scheduleFitPreview);
            form?.addEventListener('change', scheduleFitPreview);
            previewCard?.querySelectorAll('img').forEach((image) => {
                image.addEventListener('load', scheduleFitPreview);
            });

            if (stage && typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(scheduleFitPreview).observe(stage);
            }

            window.addEventListener('resize', scheduleFitPreview);
            modal?.addEventListener('shown.bs.modal', scheduleFitPreview);

            if (modal?.dataset.emcaOpen === '1' && window.bootstrap?.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
                refreshPreview();
            } else {
                scheduleFitPreview();
            }
        });
    </script>
@endpushOnce
