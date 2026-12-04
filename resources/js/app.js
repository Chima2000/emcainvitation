import jsQR from 'jsqr';
import Swal from 'sweetalert2';
import { bindCardSlotInteractions } from './card-slots';

window.emcaSwal = Swal;
window.emcaAlert = (options) => Swal.fire({
    confirmButtonText: 'OK',
    ...options,
});

window.emcaBindCardSlotInteractions = bindCardSlotInteractions;

const setupEventCreationForms = () => {
    document.querySelectorAll('form[data-event-form]').forEach((form) => {
        if (form.dataset.eventFormReady === '1') {
            return;
        }

        form.dataset.eventFormReady = '1';

        const organizationToggle = form.querySelector('[data-organization-host-toggle]');
        const organizationPanel = form.querySelector('[data-organization-host-panel]');
        const organizationInput = organizationPanel?.querySelector('[name="organization_name"]');
        const colorList = form.querySelector('[data-dress-code-color-list]');
        const colorTemplate = form.querySelector('[data-dress-code-color-template]');
        const colorAddButton = form.querySelector('[data-add-dress-code-color]');
        const previewCard = form.querySelector('[data-preview-card]');
        const templatePicker = form.querySelector('[data-template-picker]');
        const templateSearch = form.querySelector('[data-template-select-search]');
        const templateMenu = form.querySelector('[data-template-results]');
        const templateToggle = form.querySelector('[data-template-menu-toggle]');
        const templateEmpty = form.querySelector('[data-template-select-empty]');
        const slotsInput = form.querySelector('[data-create-slots]');
        const slotKey = form.querySelector('[data-create-slot-key]');
        const slotTop = form.querySelector('[data-create-slot-top]');
        const slotLeft = form.querySelector('[data-create-slot-left]');
        const slotWidth = form.querySelector('[data-create-slot-width]');
        const slotHeight = form.querySelector('[data-create-slot-height]');
        const slotAlign = form.querySelector('[data-create-slot-align]');
        const canPlace = Boolean(slotsInput && previewCard);
        let templateMenuOpen = false;
        let templateQuery = '';
        const selectedTemplateId = () => form.querySelector('[name="invitation_template_id"]:checked')?.value
            || form.querySelector('[name="invitation_template_id"]')?.value
            || '';
        const previewTemplates = form.dataset.previewTemplates ? JSON.parse(form.dataset.previewTemplates) : {};
        const previewDefault = form.dataset.previewDefault ? JSON.parse(form.dataset.previewDefault) : {};
        const slotDefaults = form.dataset.previewSlotDefaults ? JSON.parse(form.dataset.previewSlotDefaults) : {};
        let nextColorIndex = colorList?.querySelectorAll('[data-dress-code-color-row]').length || 0;
        let slots = (() => {
            if (!slotsInput) {
                return { ...slotDefaults };
            }

            try {
                return { ...slotDefaults, ...JSON.parse(slotsInput.value || '{}') };
            } catch (error) {
                return { ...slotDefaults };
            }
        })();
        let activeSlotKey = slotKey?.value || 'headline';
        let lastTemplateId = selectedTemplateId();
        let slotBindings = null;
        const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
        const round = (value) => Math.round(value * 2) / 2;

        const readValue = (name) => form.querySelector(`[name="${name}"]`)?.value.trim() || '';
        const categoryWording = form.dataset.categoryWording ? JSON.parse(form.dataset.categoryWording) : {};
        const placeholderCopy = {
            title: form.dataset.previewPlaceholderTitle || 'Event title',
            when: form.dataset.previewPlaceholderWhen || 'Your date and time',
            venue: form.dataset.previewPlaceholderVenue || 'Your venue',
            message: form.dataset.previewPlaceholderMessage || 'Message on the card',
            guest: form.dataset.previewPlaceholderGuest || "A guest's name",
            hosts: form.dataset.previewPlaceholderHosts || 'Your names here',
            invite_line: form.dataset.previewPlaceholderInvite || 'Familia ya … wanayofuraha kukualika',
            guest_title_line: form.dataset.previewPlaceholderGuestTitles || 'NDG / BW&BI / MWL / DR / MCH',
            closing_line: form.dataset.previewPlaceholderClosing || 'Kufika kwako ndio mafanikio ya sherehe hii.',
            contact_line: form.dataset.previewPlaceholderContact || 'Mawasiliano: 07XX XXX XXX',
            kicker: form.dataset.previewPlaceholderKicker || '',
            headline: form.dataset.previewPlaceholderHeadline || '',
            dress_code: form.dataset.previewPlaceholderDress || '',
        };
        const wordingInputMap = {
            title: 'title',
            kicker: 'kicker',
            headline: 'headline',
            invite_line: 'invite_line',
            guest_title_line: 'guest_title_line',
            message: 'message',
            closing_line: 'closing_line',
            contact_line: 'contact_line',
            venue: 'venue',
            dress_code: 'dress_code',
        };
        const applyCategoryWording = () => {
            const slug = form.querySelector('[name="type"]')?.value;
            const wording = slug ? categoryWording[slug] : null;

            if (!wording) {
                return;
            }

            Object.entries(wordingInputMap).forEach(([inputName, key]) => {
                const input = form.querySelector(`[name="${inputName}"]`);

                if (input && wording[key]) {
                    input.placeholder = wording[key];
                }
            });

            placeholderCopy.title = wording.title || placeholderCopy.title;
            placeholderCopy.venue = wording.venue || placeholderCopy.venue;
            placeholderCopy.message = wording.message || placeholderCopy.message;
            placeholderCopy.invite_line = wording.invite_line || placeholderCopy.invite_line;
            placeholderCopy.guest_title_line = wording.guest_title_line || placeholderCopy.guest_title_line;
            placeholderCopy.closing_line = wording.closing_line || placeholderCopy.closing_line;
            placeholderCopy.contact_line = wording.contact_line || placeholderCopy.contact_line;
            placeholderCopy.kicker = wording.kicker || placeholderCopy.kicker;
            placeholderCopy.headline = wording.headline || placeholderCopy.headline;
            placeholderCopy.dress_code = wording.dress_code || placeholderCopy.dress_code;

            if (wording.headline) {
                form.dataset.previewInviteHeadline = wording.headline;
            }
        };
        const usesPlaceholders = previewCard?.dataset.previewPlaceholders === '1';
        const setCardText = (name, value, hideWhenEmpty = false) => {
            const field = previewCard?.querySelector(`[data-card-field="${name}"]`);

            if (!field) {
                return;
            }

            const empty = value === '';

            if (usesPlaceholders && empty && placeholderCopy[name]) {
                field.textContent = placeholderCopy[name];
                field.classList.add('jp-card__is-placeholder');
                field.hidden = false;

                return;
            }

            field.classList.remove('jp-card__is-placeholder');
            field.textContent = value;

            if (hideWhenEmpty) {
                field.hidden = empty;
            }
        };
        const writeSlots = () => {
            if (slotsInput) {
                slotsInput.value = JSON.stringify(slots);
            }
        };
        const applySlotStyles = () => {
            if (!previewCard) {
                return;
            }

            const placedSlots = canPlace
                ? slots
                : (previewTemplates[selectedTemplateId()]?.textSlots || null);
            const placed = Boolean(placedSlots && Object.keys(placedSlots).length);

            previewCard.classList.toggle('jp-card--placed', placed);
            previewCard.classList.toggle('is-editing', canPlace && placed);

            if (!placed) {
                return;
            }

            previewCard.querySelectorAll('[data-card-slot]').forEach((node) => {
                const key = node.dataset.cardSlot;
                const slot = placedSlots[key];

                node.classList.toggle('is-active', canPlace && key === activeSlotKey);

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

            if (canPlace) {
                slotBindings?.paintHandles();
            }
        };
        const syncSlotTools = () => {
            const slot = slots[activeSlotKey] || slotDefaults[activeSlotKey];

            if (!slot) {
                return;
            }

            if (slotKey) {
                slotKey.value = activeSlotKey;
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

            activeSlotKey = key;
            syncSlotTools();
            applySlotStyles();
        };
        const updateActiveSlot = (patch) => {
            const next = {
                ...slots[activeSlotKey],
                ...patch,
            };

            if (Object.prototype.hasOwnProperty.call(patch, 'height') && (patch.height === null || patch.height === '')) {
                delete next.height;
            }

            slots[activeSlotKey] = next;
            writeSlots();
            syncSlotTools();
            applySlotStyles();
        };
        const loadSlotsForTemplate = (templateId) => {
            if (!canPlace) {
                return;
            }

            slots = { ...slotDefaults, ...(previewTemplates[templateId]?.textSlots || {}) };
            writeSlots();
            syncSlotTools();
        };
        const updatePreview = () => {
            if (!previewCard) {
                return;
            }

            const selectedType = form.querySelector('[name="type"]');
            const selectedTypeLabel = selectedType?.selectedOptions[0]?.textContent.trim() || '';
            const templateId = selectedTemplateId();

            if (canPlace && templateId !== lastTemplateId) {
                lastTemplateId = templateId;
                loadSlotsForTemplate(templateId);
            }

            const design = templateId
                ? previewTemplates[templateId]
                : { ...previewDefault, kicker: selectedTypeLabel, headline: null, message: null };

            if (design) {
                ['classic', 'elegant', 'modern', 'minimal'].forEach((layout) => {
                    previewCard.classList.toggle(`jp-card--${layout}`, design.layout === layout);
                });
                previewCard.style.setProperty('--jp-paper', design.paper);
                previewCard.style.setProperty('--jp-ink', design.ink);
                previewCard.style.setProperty('--jp-accent', design.accent);
                previewCard.style.setProperty('--jp-font', design.fontFamily);
                previewCard.style.setProperty('--jp-bg', design.backgroundUrl
                    ? `url("${encodeURI(design.backgroundUrl).replaceAll('"', '%22')}")`
                    : 'none');

                const photo = previewCard.querySelector('[data-card-photo]');
                const showPhoto = Boolean(design.portraitSlot && design.portraitUrl);
                previewCard.classList.toggle('jp-card--has-photo', showPhoto);
                [...previewCard.classList].filter((name) => name === 'jp-card--scene' || name.startsWith('jp-card--scene-')).forEach((name) => previewCard.classList.remove(name));

                const placing = canPlace || Boolean(design.textSlots && Object.keys(design.textSlots).length);

                if (design.scene && !placing) {
                    previewCard.classList.add('jp-card--scene', `jp-card--scene-${design.scene}`);
                }

                if (photo) {
                    photo.hidden = !showPhoto;
                    photo.classList.remove('jp-card__photo--arch', 'jp-card__photo--circle', 'jp-card__photo--frame');
                    photo.classList.add(`jp-card__photo--${design.portraitSlot?.shape || 'frame'}`);
                    ['top', 'left', 'width', 'height', 'radius', 'clip'].forEach((key) => {
                        const value = design.portraitSlot?.box?.[key];

                        if (value) {
                            photo.style.setProperty(`--photo-${key}`, value);
                        } else {
                            photo.style.removeProperty(`--photo-${key}`);
                        }
                    });

                    if (design.portraitSlot?.box?.copy) {
                        previewCard.style.setProperty('--photo-copy', design.portraitSlot.box.copy);
                    } else {
                        previewCard.style.removeProperty('--photo-copy');
                    }

                    if (showPhoto) {
                        photo.src = design.portraitUrl;
                    }
                }
            }

            applySlotStyles();

            const usesOrganizationName = Boolean(organizationToggle?.checked);
            const host = usesOrganizationName ? readValue('organization_name') : readValue('host_name');
            const partner = readValue('partner_name');
            const dateValue = readValue('event_date');
            const eventDate = dateValue ? new Date(dateValue) : null;
            const formattedDate = eventDate && !Number.isNaN(eventDate.getTime())
                ? new Intl.DateTimeFormat(document.documentElement.lang || 'en', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit',
                }).format(eventDate)
                : '';
            const headline = readValue('headline') || design?.headline || form.dataset.previewInviteHeadline || placeholderCopy.headline;
            const message = readValue('message') || design?.message || '';
            const dressCode = readValue('dress_code');
            const weddingLine = (name, pattern) => {
                const value = readValue(name);

                return value && pattern ? pattern.replace('__VALUE__', value) : '';
            };

            setCardText('kicker', readValue('kicker') || design?.kicker || selectedTypeLabel || placeholderCopy.kicker);
            setCardText('title', readValue('title'), true);
            setCardText('hosts', `${host}${partner ? ` & ${partner}` : ''}`, true);
            setCardText('invite_line', readValue('invite_line'), true);
            setCardText('guest_title_line', readValue('guest_title_line'), true);
            setCardText('headline', headline);
            setCardText('when', formattedDate, true);
            setCardText('venue', readValue('venue'), true);
            setCardText('message', message, true);
            setCardText('closing_line', readValue('closing_line'), true);
            setCardText('contact_line', readValue('contact_line'), true);

            const linesHost = previewCard.querySelector('[data-card-lines]');

            if (linesHost) {
                const type = form.querySelector('[name="type"]')?.value;
                const lines = [];

                if (type === 'wedding') {
                    const couple = [readValue('bride_name'), readValue('groom_name')].filter(Boolean).join(' & ');

                    if (couple) {
                        lines.push(couple);
                    }

                    [
                        weddingLine('bride_family', form.dataset.previewBrideFamily),
                        weddingLine('groom_family', form.dataset.previewGroomFamily),
                        weddingLine('ceremony_place', form.dataset.previewVows),
                        weddingLine('arrive_by', form.dataset.previewArrive),
                    ].filter(Boolean).forEach((line) => lines.push(line));
                }

                linesHost.replaceChildren(...lines.map((text) => {
                    const line = document.createElement('p');
                    line.textContent = text;

                    return line;
                }));
            }

            const dressCodeField = previewCard.querySelector('[data-card-field="dress_code"]');
            if (dressCodeField) {
                dressCodeField.textContent = dressCode ? `${form.dataset.previewDressPrefix}: ${dressCode}` : '';
                dressCodeField.hidden = !dressCode;
            }

            const colorContainer = previewCard.querySelector('[data-card-field="dress_code_colors"]');
            const colors = [...(colorList?.querySelectorAll('[data-dress-code-color-input]') || [])]
                .map((input) => input.value)
                .filter((color) => /^#[0-9a-f]{6}$/i.test(color));

            if (colorContainer) {
                colorContainer.replaceChildren(...colors.map((color) => {
                    const swatch = document.createElement('span');
                    swatch.className = 'jp-card__color-swatch';
                    swatch.style.backgroundColor = color;
                    swatch.title = color;
                    swatch.setAttribute('aria-label', color);

                    return swatch;
                }));
                colorContainer.hidden = colors.length === 0;
            }
        };
        const syncOrganizationName = () => {
            const enabled = Boolean(organizationToggle?.checked);

            if (organizationPanel) {
                organizationPanel.hidden = !enabled;
            }

            if (organizationInput) {
                organizationInput.disabled = !enabled;
                organizationInput.required = enabled;
            }

            updatePreview();
        };
        const attachColorRow = (row) => {
            const input = row.querySelector('[data-dress-code-color-input]');
            const label = row.querySelector('[data-dress-code-color-label]');

            input?.addEventListener('input', () => {
                if (label) {
                    label.textContent = input.value;
                }

                updatePreview();
            });
            row.querySelector('[data-remove-dress-code-color]')?.addEventListener('click', () => {
                row.remove();
                updatePreview();
            });
        };

        colorList?.querySelectorAll('[data-dress-code-color-row]').forEach(attachColorRow);
        colorAddButton?.addEventListener('click', () => {
            const row = colorTemplate?.content.firstElementChild?.cloneNode(true);
            const input = row?.querySelector('[data-dress-code-color-input]');

            if (!row || !input || !colorList) {
                return;
            }

            input.id = `${form.dataset.eventFieldPrefix || 'event-'}dress_code_color_${nextColorIndex++}`;
            colorList.append(row);
            attachColorRow(row);
            updatePreview();
        });

        const renderTemplateMenu = () => {
            let visibleCount = 0;

            form.querySelectorAll('[data-template-choice]').forEach((choice) => {
                const haystack = choice.dataset.templateName ?? '';
                const matches = templateQuery === '' || haystack.includes(templateQuery);

                choice.hidden = !matches;

                if (matches) {
                    visibleCount += 1;
                }
            });

            const noneChoice = form.querySelector('[data-template-none]');

            if (noneChoice) {
                noneChoice.hidden = templateQuery !== '';
            }

            if (templateMenu) {
                templateMenu.hidden = !templateMenuOpen;
            }

            templateSearch?.setAttribute('aria-expanded', templateMenuOpen ? 'true' : 'false');
            templateToggle?.setAttribute('aria-expanded', templateMenuOpen ? 'true' : 'false');

            if (templateEmpty) {
                templateEmpty.hidden = !templateMenuOpen || templateQuery === '' || visibleCount > 0;
            }
        };
        const openTemplateMenu = (query) => {
            templateQuery = query;
            templateMenuOpen = true;
            renderTemplateMenu();
        };
        const closeTemplateMenu = () => {
            templateQuery = '';
            templateMenuOpen = false;
            renderTemplateMenu();
        };

        organizationToggle?.addEventListener('change', syncOrganizationName);
        templateToggle?.addEventListener('click', () => {
            if (templateMenuOpen) {
                closeTemplateMenu();

                return;
            }

            openTemplateMenu('');
            templateSearch?.focus();
            templateSearch?.select();
        });
        templateSearch?.addEventListener('focus', () => {
            templateSearch.select();
        });
        templateSearch?.addEventListener('input', () => {
            const query = templateSearch.value.trim().toLowerCase();

            if (query === '') {
                const none = form.querySelector('[data-template-none] input');

                if (none) {
                    none.checked = true;
                }

                closeTemplateMenu();
                updatePreview();

                return;
            }

            openTemplateMenu(query);
        });
        templateMenu?.addEventListener('change', (event) => {
            const choice = event.target.closest('[data-template-choice], [data-template-none]');
            const label = choice?.querySelector('span')?.textContent.trim() ?? '';

            if (templateSearch) {
                templateSearch.value = event.target.value === '' ? '' : label;
            }

            closeTemplateMenu();
            updatePreview();
        });
        document.addEventListener('click', (event) => {
            if (!templateMenuOpen || templatePicker?.contains(event.target)) {
                return;
            }

            closeTemplateMenu();
        });

        if (canPlace) {
            slotBindings = bindCardSlotInteractions({
                preview: previewCard,
                getSlots: () => slots,
                setSlots: (next) => {
                    slots = next;
                },
                selectSlot,
                onChange: () => {
                    writeSlots();
                    syncSlotTools();
                    applySlotStyles();
                },
            });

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
            form.querySelector('[data-create-reset-slots]')?.addEventListener('click', () => {
                loadSlotsForTemplate(selectedTemplateId());
                selectSlot(activeSlotKey);
                updatePreview();
            });
            writeSlots();
            syncSlotTools();
            applySlotStyles();
        }

        form.addEventListener('input', updatePreview);
        form.addEventListener('change', (event) => {
            if (event.target?.matches?.('[name="type"]') || event.target?.closest?.('[data-preview-input="type"]')) {
                applyCategoryWording();
            }

            updatePreview();
        });
        applyCategoryWording();
        syncOrganizationName();
        closeTemplateMenu();
    });
};

const isMobileDevice = () => {
    if (typeof navigator.userAgentData?.mobile === 'boolean') {
        return navigator.userAgentData.mobile;
    }

    const shortestSide = Math.min(window.screen.width, window.screen.height);

    return window.matchMedia('(pointer: coarse)').matches && shortestSide <= 900;
};

const doorWaitMs = 3000;
const doorMessageMs = 4000;
let doorCheckStartedAt = 0;

const showDoorLoading = () => {
    const card = document.querySelector('[data-door-card]');
    const body = card?.querySelector('.card-body');

    if (!body || body.querySelector('[data-door-loading]')) {
        return;
    }

    const loading = document.createElement('div');
    loading.dataset.doorLoading = '1';
    loading.setAttribute('role', 'status');
    loading.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span></span>';
    loading.lastElementChild.textContent = card.dataset.doorChecking || 'Checking the card…';
    body.prepend(loading);
};

const setDoorBusy = (busy) => {
    document.querySelectorAll('[data-door-card] button, [data-door-card] input').forEach((control) => {
        control.disabled = busy;
    });
};

const revealDoorResult = (result) => {
    document.querySelector('[data-door-loading]')?.remove();
    result.dataset.doorReady = '1';
    setDoorBusy(false);
    doorCheckStartedAt = 0;

    if (result.dataset.doorResult === 'denied' && isMobileDevice() && typeof navigator.vibrate === 'function') {
        navigator.vibrate([280, 120, 280, 120, 360]);
    }

    window.setTimeout(() => {
        result.style.transition = 'opacity 0.2s ease';
        result.style.opacity = '0';
        window.setTimeout(() => result.remove(), 200);
    }, doorMessageMs);
    showScannerVerdict(result.dataset.doorResult);
};

const showScannerVerdict = (kind) => {
    const stage = document.querySelector('[data-scanner-stage]');
    const verdict = document.querySelector('[data-scanner-verdict]');
    const icon = verdict?.querySelector('[data-scanner-icon]');

    if (!stage || !verdict || !icon || (kind !== 'verified' && kind !== 'denied')) {
        return;
    }

    const line = document.querySelector('[data-scanner-line]');

    if (line) {
        line.hidden = true;
    }
    const video = stage.querySelector('[data-scanner]');

    if (video) {
        video.hidden = true;
    }

    icon.className = kind === 'verified' ? 'fi fi-rr-check' : 'fi fi-rr-cross';
    verdict.dataset.scannerVerdict = kind;
    verdict.hidden = false;
    stage.hidden = false;

    window.setTimeout(() => {
        verdict.hidden = true;
        stage.hidden = true;
    }, 3000);
};

const settleDoorResult = () => {
    const result = document.querySelector('[data-door-result]:not([data-door-holding])');

    if (!result) {
        if (doorCheckStartedAt) {
            document.querySelector('[data-door-loading]')?.remove();
            setDoorBusy(false);
            doorCheckStartedAt = 0;
        }

        return;
    }

    result.dataset.doorHolding = '1';
    showDoorLoading();
    setDoorBusy(true);

    const started = doorCheckStartedAt || Date.now();
    const wait = Math.max(0, doorWaitMs - (Date.now() - started));

    window.setTimeout(() => revealDoorResult(result), wait);
};

const setupDoorArrivals = () => {
    document.querySelectorAll('[data-door-arrival-list]').forEach((list) => {
        if (list.dataset.doorArrivalReady === '1') {
            return;
        }

        list.dataset.doorArrivalReady = '1';

        const items = [...list.querySelectorAll('[data-door-arrival]')];
        const pager = list.parentElement?.querySelector('[data-door-arrival-pager]');
        const previous = pager?.querySelector('[data-door-arrival-prev]');
        const next = pager?.querySelector('[data-door-arrival-next]');
        const pageSize = 5;
        let page = 0;
        const lastPage = Math.max(0, Math.ceil(items.length / pageSize) - 1);

        const showPage = () => {
            items.forEach((item, index) => {
                item.hidden = index < page * pageSize || index >= (page + 1) * pageSize;
            });

            if (previous) {
                previous.hidden = page === 0;
            }

            if (next) {
                next.hidden = page >= lastPage;
            }
        };

        previous?.addEventListener('click', () => {
            page = Math.max(0, page - 1);
            showPage();
        });

        next?.addEventListener('click', () => {
            page = Math.min(lastPage, page + 1);
            showPage();
        });

        showPage();
    });
};

const setupGuestRows = () => {
    document.querySelectorAll('[data-guest-row-list]').forEach((list) => {
        if (list.dataset.guestRowReady === '1') {
            return;
        }

        list.dataset.guestRowReady = '1';

        const items = [...list.querySelectorAll('[data-guest-row]')];
        const pager = list.closest('[data-guest-list]')?.querySelector('[data-guest-row-pager]');
        const previous = pager?.querySelector('[data-guest-row-prev]');
        const next = pager?.querySelector('[data-guest-row-next]');
        const pageSize = 5;
        let page = 0;
        const lastPage = Math.max(0, Math.ceil(items.length / pageSize) - 1);

        const showPage = () => {
            items.forEach((item, index) => {
                item.hidden = index < page * pageSize || index >= (page + 1) * pageSize;
            });

            if (previous) {
                previous.hidden = page === 0;
            }

            if (next) {
                next.hidden = page >= lastPage;
            }
        };

        previous?.addEventListener('click', () => {
            page = Math.max(0, page - 1);
            showPage();
        });

        next?.addEventListener('click', () => {
            page = Math.min(lastPage, page + 1);
            showPage();
        });

        showPage();
    });
};

const setupSubscriptionForms = () => {
    document.querySelectorAll('[data-subscription-form]').forEach((form) => {
        if (form.dataset.subscriptionFormReady === '1') {
            return;
        }

        form.dataset.subscriptionFormReady = '1';

        const balance = Number(form.querySelector('[data-wallet-balance]')?.dataset.walletBalance ?? 0);
        const walletButton = form.querySelector('[data-wallet-pay]');
        const shortNote = form.querySelector('[data-wallet-short]');
        const paymentMethods = form.querySelector('[data-payment-methods]');
        let lastPeriod = form.querySelector('[name="period"]:checked')?.value || '';

        const syncPrices = () => {
            const selected = form.querySelector('[name="period"]:checked');
            const price = Number(selected?.dataset.price ?? 0);

            form.querySelectorAll('[data-selected-price]').forEach((node) => {
                node.textContent = price.toLocaleString('en-US');
            });

            if (walletButton) {
                const canAfford = selected !== null && balance >= price;
                walletButton.disabled = ! canAfford;

                if (shortNote) {
                    shortNote.hidden = canAfford || selected === null;
                }
            }
        };

        const scrollToPaymentMethods = () => {
            if (! paymentMethods) {
                return;
            }

            paymentMethods.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        form.addEventListener('change', (event) => {
            const target = event.target;

            if (! (target instanceof HTMLInputElement)) {
                syncPrices();

                return;
            }

            if (target.name === 'period') {
                const nextPeriod = target.value;

                if (nextPeriod !== lastPeriod) {
                    lastPeriod = nextPeriod;
                    scrollToPaymentMethods();
                }
            }

            syncPrices();
        });

        form.querySelectorAll('[name="period"]').forEach((input) => {
            input.addEventListener('click', () => {
                if (input instanceof HTMLInputElement && input.checked && input.value === lastPeriod) {
                    scrollToPaymentMethods();
                }
            });
        });

        syncPrices();
    });
};

const setupOtpFields = () => {
    document.querySelectorAll('[data-otp-input]').forEach((input) => {
        if (!(input instanceof HTMLInputElement) || input.dataset.otpReady === '1') {
            return;
        }

        input.dataset.otpReady = '1';

        const form = input.closest('form');
        const autoSubmit = Boolean(form?.hasAttribute('data-otp-auto-submit'));
        let submitting = false;

        const digits = () => input.value.replace(/\D/g, '').slice(0, 6);

        const syncValue = () => {
            const value = digits();
            input.value = value;

            return value;
        };

        input.addEventListener('input', () => {
            const value = syncValue();

            if (! autoSubmit || ! form || submitting || value.length < 6) {
                return;
            }

            if (typeof form.requestSubmit === 'function') {
                submitting = true;
                form.querySelectorAll('[type="submit"]').forEach((button) => {
                    button.disabled = true;
                });
                form.requestSubmit();

                return;
            }

            submitting = true;
            form.submit();
        });

        input.addEventListener('blur', () => {
            syncValue();
        });
    });
};

const setupEmcaSwal = () => {
    document.querySelectorAll('[data-emca-swal]').forEach((node) => {
        if (node.dataset.emcaSwalFired === '1') {
            return;
        }

        node.dataset.emcaSwalFired = '1';

        const text = node.textContent.trim();

        node.hidden = true;

        window.emcaAlert({
            icon: node.dataset.emcaSwalIcon || 'info',
            title: node.dataset.emcaSwalTitle || undefined,
            text: text === '' ? undefined : text,
        });
    });
};

const setupRegistrationCopy = () => {
    document.querySelectorAll('[data-copy-registration-url]').forEach((button) => {
        if (button.dataset.copyReady === '1') {
            return;
        }

        button.dataset.copyReady = '1';
        button.addEventListener('click', async () => {
            const url = button.closest('.card-body')?.querySelector('[data-registration-url]')?.textContent?.trim();

            if (! url || ! navigator.clipboard?.writeText) {
                return;
            }

            try {
                await navigator.clipboard.writeText(url);
                window.emcaAlert?.({
                    icon: 'success',
                    title: button.dataset.copied || 'Link copied',
                    timer: 1600,
                    showConfirmButton: false,
                });
            } catch (error) {
                // Clipboard can fail without a secure context; leave the URL visible.
            }
        });
    });
};

const setupTemplateHoverPreview = () => {
    if (document.body.dataset.templateHoverReady === '1') {
        return;
    }

    document.body.dataset.templateHoverReady = '1';

    const findPreview = (choice) => choice?.closest('[data-template-picker]')?.querySelector('[data-template-hover-preview]');

    const hidePreview = (preview) => {
        if (!preview) {
            return;
        }

        preview.hidden = true;
        preview.setAttribute('aria-hidden', 'true');
    };

    const showPreview = (choice, event) => {
        const preview = findPreview(choice);

        if (!preview || !choice.dataset.templatePreview) {
            return;
        }

        let design = null;

        try {
            design = JSON.parse(choice.dataset.templatePreview);
        } catch (error) {
            hidePreview(preview);

            return;
        }

        const card = preview.querySelector('[data-template-hover-card]');
        const name = preview.querySelector('[data-template-hover-name]');
        const label = choice.querySelector('span')?.childNodes[0]?.textContent?.trim()
            || choice.querySelector('span')?.textContent?.trim()
            || '';

        if (card) {
            card.style.background = design.paper || '#fff8f4';
            card.style.color = design.ink || '#1c1c1c';
            card.style.borderColor = design.accent || 'rgba(15, 23, 42, 0.12)';
            card.textContent = label;
        }

        if (name) {
            name.textContent = label;
        }

        const offset = 18;
        preview.style.left = `${event.clientX + offset}px`;
        preview.style.top = `${event.clientY + offset}px`;
        preview.hidden = false;
        preview.removeAttribute('aria-hidden');
    };

    document.addEventListener('mouseover', (event) => {
        const choice = event.target.closest('[data-template-choice]');

        if (!choice || choice.hidden || !choice.dataset.templatePreview) {
            return;
        }

        showPreview(choice, event);
    });

    document.addEventListener('mousemove', (event) => {
        const choice = event.target.closest('[data-template-choice]');

        if (!choice || choice.hidden || !choice.dataset.templatePreview) {
            return;
        }

        const preview = findPreview(choice);

        if (!preview || preview.hidden) {
            return;
        }

        const offset = 18;
        preview.style.left = `${event.clientX + offset}px`;
        preview.style.top = `${event.clientY + offset}px`;
    });

    document.addEventListener('mouseout', (event) => {
        const choice = event.target.closest('[data-template-choice]');

        if (!choice || choice.contains(event.relatedTarget)) {
            return;
        }

        hidePreview(findPreview(choice));
    });
};

const initPage = () => {
    settleDoorResult();
    setupDoorArrivals();
    setupGuestRows();
    setupEventCreationForms();
    setupOtpFields();
    setupSubscriptionForms();
    setupEmcaSwal();
    setupTemplateHoverPreview();
    setupRegistrationCopy();

    document.querySelectorAll('[data-qr]').forEach((node) => {
        if (!window.QRCode || !node.dataset.qr || node.dataset.qrReady === '1') {
            return;
        }

        node.dataset.qrReady = '1';

        new window.QRCode(node, {
            text: node.dataset.qr,
            width: 144,
            height: 144,
            colorDark: '#16171a',
            colorLight: '#ffffff',
            correctLevel: window.QRCode.CorrectLevel.M,
        });
    });

    {
        const setupFormDrafts = () => {
            document.querySelectorAll('form[data-profile-draft], form[data-event-draft]').forEach((form) => {
                if (form.dataset.formDraftReady === '1') {
                    return;
                }

                form.dataset.formDraftReady = '1';

                const storageKey = form.dataset.profileDraftKey || form.dataset.eventDraftKey;

                if (! storageKey) {
                    return;
                }

                const draftFields = () => [...form.querySelectorAll('[data-draft-field][name]')];

                const readDraft = () => {
                    try {
                        return JSON.parse(window.sessionStorage.getItem(storageKey) || 'null');
                    } catch (error) {
                        return null;
                    }
                };

                const readFieldValue = (field) => {
                    if (field instanceof HTMLInputElement && (field.type === 'checkbox' || field.type === 'radio')) {
                        return field.checked;
                    }

                    return field.value;
                };

                const applyFieldValue = (field, value) => {
                    if (field instanceof HTMLInputElement && field.type === 'checkbox') {
                        field.checked = Boolean(value);

                        return;
                    }

                    if (field instanceof HTMLInputElement && field.type === 'radio') {
                        field.checked = field.value === String(value);

                        return;
                    }

                    if (typeof value !== 'string') {
                        return;
                    }

                    field.value = value;

                    if (field.dataset.locationCountry !== undefined
                        || field.dataset.locationRegion !== undefined
                        || field.dataset.locationDistrict !== undefined
                        || field.dataset.locationWard !== undefined) {
                        field.dataset.current = value === '__manual__'
                            ? (readDraft()?.[`${field.name}_manual`] || value)
                            : value;
                    }
                };

                const writeDraft = () => {
                    const values = {};

                    draftFields().forEach((field) => {
                        if (field instanceof HTMLInputElement && field.type === 'radio') {
                            if (field.checked) {
                                values[field.name] = field.value;
                            }

                            return;
                        }

                        values[field.name] = readFieldValue(field);
                    });

                    values.__step = form.dataset.currentStep || form.dataset.startStep || '1';

                    window.sessionStorage.setItem(storageKey, JSON.stringify(values));
                };

                const applyDraft = () => {
                    const draft = readDraft();

                    if (! draft || typeof draft !== 'object') {
                        return;
                    }

                    draftFields().forEach((field) => {
                        if (! Object.prototype.hasOwnProperty.call(draft, field.name)) {
                            return;
                        }

                        applyFieldValue(field, draft[field.name]);
                    });

                    if (draft.__step) {
                        form.dataset.startStep = String(draft.__step);
                    }
                };

                applyDraft();
                form.dispatchEvent(new Event('input', { bubbles: true }));
                form.dispatchEvent(new Event('change', { bubbles: true }));

                form.addEventListener('input', writeDraft);
                form.addEventListener('change', writeDraft);
                form.addEventListener('submit', () => {
                    window.sessionStorage.removeItem(storageKey);
                });
            });
        };

        setupFormDrafts();

        const manualValue = '__manual__';
        const locationForms = [...document.querySelectorAll('[data-location-form]')];
        const itemCache = new Map();

        const fetchItems = async (url) => {
            if (itemCache.has(url)) {
                return itemCache.get(url);
            }

            const promise = fetch(url, { headers: { Accept: 'application/json' } }).then(async (response) => {
                if (! response.ok) {
                    throw new Error(`Location lookup failed with status ${response.status}.`);
                }

                const payload = await response.json();

                return Array.isArray(payload.items)
                    ? payload.items.map((item) => (typeof item === 'string' ? item : item.name)).filter(Boolean)
                    : [];
            });

            itemCache.set(url, promise);

            return promise;
        };

        const setupLocationFields = async (form) => {
            const fields = form.querySelector('[data-location-fields]');
            const base = (form.dataset.locationsBase || '').replace(/\/$/, '');

            if (! fields || ! base) {
                return;
            }

            const country = fields.querySelector('[data-location-country]');
            const region = fields.querySelector('[data-location-region]');
            const district = fields.querySelector('[data-location-district]');
            const ward = fields.querySelector('[data-location-ward]');
            const required = fields.dataset.locationRequired === 'true';
            const manualLabel = fields.dataset.locationManualLabel;
            const optionLists = {
                country: [],
                region: [],
                district: [],
                ward: [],
            };

            const showManualField = (name, select) => {
                const panel = fields.querySelector(`[data-location-manual-panel="${name}"]`);
                const input = fields.querySelector(`[data-location-manual="${name}"]`);
                const isManual = select.value === manualValue;

                panel?.classList.toggle('d-none', ! isManual);

                if (input) {
                    input.required = required && isManual;
                }
            };

            const setOptions = (select, key, placeholder, values, current = '') => {
                optionLists[key] = values;
                const search = fields.querySelector(`[data-location-search="${key}"]`);
                const query = (search?.value || '').trim().toLowerCase();
                const filtered = query
                    ? values.filter((value) => value.toLowerCase().includes(query))
                    : values;

                select.replaceChildren(new Option(placeholder, ''));
                filtered.forEach((value) => select.add(new Option(value, value)));
                select.add(new Option(manualLabel, manualValue));

                if (values.includes(current)) {
                    select.value = current;
                } else if (current) {
                    select.value = manualValue;
                } else if (values.length === 0) {
                    select.value = manualValue;
                } else {
                    select.value = '';
                }

                showManualField(key, select);

                return select.value;
            };

            const bindSearch = (key, select, placeholder) => {
                const search = fields.querySelector(`[data-location-search="${key}"]`);

                search?.addEventListener('input', () => {
                    const current = select.value === manualValue
                        ? (fields.querySelector(`[data-location-manual="${key}"]`)?.value || select.dataset.current || '')
                        : select.value;

                    setOptions(select, key, placeholder, optionLists[key], current);
                });
            };

            const loadRegions = async (current = '') => {
                if (! country.value || country.value === manualValue) {
                    return setOptions(region, 'region', 'Choose a region', [], current);
                }

                const items = await fetchItems(`${base}/regions?country=${encodeURIComponent(country.value)}&limit=500`);

                return setOptions(region, 'region', 'Choose a region', items, current);
            };

            const loadDistricts = async (current = '') => {
                if (! country.value || country.value === manualValue || ! region.value || region.value === manualValue) {
                    return setOptions(district, 'district', 'Choose a district', [], current);
                }

                const items = await fetchItems(
                    `${base}/districts?country=${encodeURIComponent(country.value)}&region=${encodeURIComponent(region.value)}&limit=500`,
                );

                return setOptions(district, 'district', 'Choose a district', items, current);
            };

            const loadWards = async (current = '') => {
                if (
                    ! country.value || country.value === manualValue
                    || ! region.value || region.value === manualValue
                    || ! district.value || district.value === manualValue
                ) {
                    return setOptions(ward, 'ward', 'Choose a ward', [], current);
                }

                const items = await fetchItems(
                    `${base}/wards?country=${encodeURIComponent(country.value)}&region=${encodeURIComponent(region.value)}&district=${encodeURIComponent(district.value)}&limit=500`,
                );

                return setOptions(ward, 'ward', 'Choose a ward', items, current);
            };

            bindSearch('country', country, 'Choose a country');
            bindSearch('region', region, 'Choose a region');
            bindSearch('district', district, 'Choose a district');
            bindSearch('ward', ward, 'Choose a ward');

            country.addEventListener('change', async () => {
                showManualField('country', country);
                fields.querySelector('[data-location-search="region"]').value = '';
                fields.querySelector('[data-location-search="district"]').value = '';
                fields.querySelector('[data-location-search="ward"]').value = '';

                try {
                    await loadRegions();
                    await loadDistricts();
                    await loadWards();
                } catch (error) {
                    console.error(error);
                }
            });

            region.addEventListener('change', async () => {
                showManualField('region', region);
                fields.querySelector('[data-location-search="district"]').value = '';
                fields.querySelector('[data-location-search="ward"]').value = '';

                try {
                    await loadDistricts();
                    await loadWards();
                } catch (error) {
                    console.error(error);
                }
            });

            district.addEventListener('change', async () => {
                showManualField('district', district);
                fields.querySelector('[data-location-search="ward"]').value = '';

                try {
                    await loadWards();
                } catch (error) {
                    console.error(error);
                }
            });

            ward.addEventListener('change', () => {
                showManualField('ward', ward);
            });

            try {
                const countries = await fetchItems(`${base}/countries?limit=300`);
                const remembered = (select) => select.dataset.current || select.value || '';

                setOptions(country, 'country', 'Choose a country', countries, remembered(country));
                await loadRegions(remembered(region));
                await loadDistricts(remembered(district));
                await loadWards(remembered(ward));
            } catch (error) {
                console.error(error);
                country.value = manualValue;
                setOptions(region, 'region', 'Choose a region', [], region.dataset.current || '');
                setOptions(district, 'district', 'Choose a district', [], district.dataset.current || '');
                setOptions(ward, 'ward', 'Choose a ward', [], ward.dataset.current || '');
                fields.querySelector('[data-location-error]')?.classList.remove('d-none');
            }
        };

        locationForms.forEach((form) => {
            if (form.dataset.locationReady === '1') {
                return;
            }

            form.dataset.locationReady = '1';
            setupLocationFields(form);
        });

        document.querySelectorAll('form[data-multistep]').forEach((form) => {
            const panels = [...form.querySelectorAll('[data-step-panel]')];

            if (panels.length < 2 || form.dataset.multistepReady === '1') {
                return;
            }

            form.dataset.multistepReady = '1';

            const indicators = [...form.querySelectorAll('[data-step-indicator]')];
            const previousButtons = [...form.querySelectorAll('[data-step-back]')];
            const nextButtons = [...form.querySelectorAll('[data-step-next]')];
            const submitButton = form.querySelector('[data-step-submit]');
            let currentStep = Number(form.dataset.startStep || 1);

            const validateStep = (step) => {
                const activePanel = panels.find((panel) => Number(panel.dataset.stepPanel) === step);

                if (! activePanel) {
                    return true;
                }

                const invalidInput = [...activePanel.querySelectorAll('input, select, textarea')]
                    .find((input) => ! input.disabled && ! input.checkValidity());

                if (invalidInput) {
                    invalidInput.reportValidity();

                    return false;
                }

                return true;
            };

            const persistStep = () => {
                form.dataset.currentStep = String(currentStep);
                form.dispatchEvent(new Event('change', { bubbles: true }));
            };

            const showStep = (step) => {
                currentStep = Math.min(Math.max(step, 1), panels.length);

                panels.forEach((panel) => {
                    const active = Number(panel.dataset.stepPanel) === currentStep;

                    panel.hidden = ! active;
                    panel.querySelectorAll('[data-step-required]').forEach((input) => {
                        input.required = active;
                    });
                });

                indicators.forEach((indicator) => {
                    const active = Number(indicator.dataset.stepIndicator) === currentStep;

                    indicator.classList.toggle('is-active', active);
                    indicator.classList.toggle('bg-primary', active);
                    indicator.classList.toggle('bg-light', ! active);
                    indicator.classList.toggle('text-dark', ! active);
                    indicator.classList.toggle('border', ! active);
                    indicator.setAttribute('aria-current', active ? 'step' : 'false');
                });

                previousButtons.forEach((button) => {
                    button.hidden = currentStep === 1;
                });

                nextButtons.forEach((button) => {
                    button.hidden = currentStep === panels.length;
                });

                if (submitButton) {
                    submitButton.hidden = currentStep !== panels.length;
                }

                persistStep();
            };

            const goToStep = (step) => {
                const target = Math.min(Math.max(step, 1), panels.length);

                if (target === currentStep) {
                    return;
                }

                if (target > currentStep) {
                    for (let stepNumber = currentStep; stepNumber < target; stepNumber += 1) {
                        if (! validateStep(stepNumber)) {
                            showStep(stepNumber);

                            return;
                        }
                    }
                }

                showStep(target);
            };

            nextButtons.forEach((button) => {
                button.addEventListener('click', () => goToStep(currentStep + 1));
            });

            previousButtons.forEach((button) => {
                button.addEventListener('click', () => goToStep(currentStep - 1));
            });

            form.querySelectorAll('[data-step-jump]').forEach((button) => {
                button.addEventListener('click', () => {
                    goToStep(Number(button.dataset.stepJump || 1));
                });
            });

            showStep(currentStep);
        });
    }

    const start = document.querySelector('[data-scanner-start]');
    const video = document.querySelector('[data-scanner]');
    const stage = document.querySelector('[data-scanner-stage]');
    const line = document.querySelector('[data-scanner-line]');
    const input = document.querySelector('[data-check-in-code]');
    const status = document.querySelector('[data-scanner-status]');
    const startLabel = start?.querySelector('[data-scanner-label]');

    if (!start || !video || !input || start.dataset.scannerReady === '1') {
        return;
    }

    start.dataset.scannerReady = '1';

    const setStartLabel = (label) => {
        if (startLabel) {
            startLabel.textContent = label;

            return;
        }

        start.textContent = label;
    };
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let timer = 0;
    let detector = null;
    let submitted = false;

    input.form?.addEventListener('submit', () => {
        window.setTimeout(() => {
            input.form?.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = true;
            });
        }, 0);
    });

    const setStatus = (message) => {
        if (!status) {
            return;
        }

        status.hidden = message === '';
        status.textContent = message;
    };
    const stopScanner = () => {
        window.clearInterval(timer);
        timer = 0;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.pause();
        video.srcObject = null;
        video.hidden = true;

        if (line) {
            line.hidden = true;
        }

        if (stage && stage.querySelector('[data-scanner-verdict]')?.hidden !== false) {
            stage.hidden = true;
        }

        start.dataset.scannerActive = 'false';
        start.setAttribute('aria-pressed', 'false');
        setStartLabel(start.dataset.scannerStartLabel || start.textContent);
        setStatus('');
    };
    const finishScan = (value) => {
        if (submitted) {
            return;
        }

        submitted = true;
        const code = String(value ?? '').trim();

        if (code === '') {
            submitted = false;

            return;
        }

        stopScanner();
        input.value = code;
        input.form?.requestSubmit();
    };
    const readFrame = async () => {
        if (submitted || !stream || video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA) {
            return;
        }

        if (detector) {
            try {
                const codes = await detector.detect(video);

                if (codes.length > 0) {
                    finishScan(codes[0].rawValue);

                    return;
                }
            } catch {
                detector = null;
            }
        }

        const width = video.videoWidth;
        const height = video.videoHeight;

        if (!width || !height || !context) {
            return;
        }

        const scale = Math.min(1, 480 / width);
        canvas.width = Math.floor(width * scale);
        canvas.height = Math.floor(height * scale);
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        const image = context.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });

        if (code?.data) {
            finishScan(code.data);
        }
    };

    start.addEventListener('click', async () => {
        if (stream) {
            stopScanner();

            return;
        }

        submitted = false;

        if (stage) {
            stage.hidden = false;
        }

        setStatus('');

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            setStatus(start.dataset.scannerInsecure || 'Open this site with https to use the camera, or type the card number.');

            return;
        }

        const openCamera = async (videoConstraints) => navigator.mediaDevices.getUserMedia({
            audio: false,
            video: videoConstraints,
        });

        try {
            stream = await openCamera({ facingMode: { ideal: 'environment' } });
        } catch {
            try {
                stream = await openCamera(true);
            } catch {
                setStatus(start.dataset.scannerDenied || 'Allow the camera, or type the card number.');

                return;
            }
        }

        if ('BarcodeDetector' in window) {
            try {
                const formats = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                    ? await window.BarcodeDetector.getSupportedFormats()
                    : ['qr_code'];

                if (formats.includes('qr_code')) {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                }
            } catch {
                detector = null;
            }
        }

        if (!start.dataset.scannerStartLabel) {
            start.dataset.scannerStartLabel = start.textContent.trim();
        }

        video.srcObject = stream;
        video.hidden = false;

        if (stage) {
            stage.hidden = false;
        }

        if (line) {
            line.hidden = false;
        }

        const verdict = stage?.querySelector('[data-scanner-verdict]');

        if (verdict) {
            verdict.hidden = true;
        }

        try {
            await video.play();
        } catch {
            stopScanner();

            if (stage) {
                stage.hidden = false;
            }

            setStatus(start.dataset.scannerDenied || 'Allow the camera, or type the card number.');

            return;
        }

        start.dataset.scannerActive = 'true';
        start.setAttribute('aria-pressed', 'true');
        setStartLabel(start.dataset.scannerStopLabel || 'Stop scanning');
        setStatus(start.dataset.scannerLooking || 'Point the camera at the invitation code.');
        timer = window.setInterval(() => {
            readFrame();
        }, 300);
    });
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.querySelector('[data-check-in-code]')) {
        return;
    }

    doorCheckStartedAt = Date.now();
    showDoorLoading();
    window.setTimeout(() => {
        if (doorCheckStartedAt && !document.querySelector('[data-door-result]')) {
            document.querySelector('[data-door-loading]')?.remove();
            setDoorBusy(false);
            doorCheckStartedAt = 0;
        }
    }, 8000);
}, true);

document.addEventListener('DOMContentLoaded', initPage);
document.addEventListener('emca:page-load', initPage);

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-door-refresh]')) {
        return;
    }

    window.location.reload();
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');

    if (!button) {
        return;
    }

    await navigator.clipboard.writeText(button.dataset.copy);
    const original = button.textContent;
    button.textContent = button.dataset.copied || 'Copied';
    window.setTimeout(() => {
        button.textContent = original;
    }, 1600);
});
