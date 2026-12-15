@php
    $wizard = $wizard ?? false;
    $control = 'form-select';
    $current = $event ?? null;
    $fieldId = $fieldId ?? '';
    $errorBag = $errorBag ?? 'default';
    $inputId = fn (string $name): string => $fieldId.$name;
    $invalid = fn (string $name): string => $errors->getBag($errorBag)->has($name) ? ' is-invalid' : '';
    $restoreOldInput = $errors->getBag($errorBag)->any();
    $previous = fn (string $name, mixed $fallback = '') => $restoreOldInput ? old($name, $fallback) : $fallback;
    $hostNameIsOrganization = (bool) $previous('host_name_is_organization', $current?->host_name_is_organization ?? false);
    $showHostedBy = $restoreOldInput ? (bool) old('show_hosted_by') : ($current ? (bool) $current->show_hosted_by : true);
    $dressCodeColors = $previous('dress_code_colors', $current?->dress_code_colors ?? []);
    $dressCodeColors = is_array($dressCodeColors) ? $dressCodeColors : [];
    $selectedTemplateId = (string) $previous('invitation_template_id', $current?->invitation_template_id ?? ($selectedTemplate ?? ''));
    $selectedTemplateName = $templates->first(fn ($template): bool => (string) $template->id === $selectedTemplateId)?->name ?? '';
    $selectedTypeSlug = (string) $previous('type', $current?->type?->slug ?? ($types->first()?->slug ?? ''));
    $cardWording = \App\Support\CategoryCardWording::for($selectedTypeSlug);
    $enabledModulesInput = $restoreOldInput
        ? old('enabled_modules', $current?->enabled_modules ?? \App\Support\EventModules::defaults())
        : ($current?->enabled_modules ?? \App\Support\EventModules::defaults());
    $enabledModules = \App\Support\EventModules::normalize(is_array($enabledModulesInput) ? $enabledModulesInput : null);
    $types = $types ?? collect();
    $hideTemplatePicker = $hideTemplatePicker ?? false;
    $timezoneValue = $previous('timezone', $current?->timezone ?? config('events.default_timezone', 'Africa/Dar_es_Salaam'));
    $timezoneOptions = [
        'Africa/Dar_es_Salaam' => __('East Africa Time (Dar es Salaam)'),
        'Africa/Nairobi' => __('East Africa Time (Nairobi)'),
        'Africa/Kampala' => __('East Africa Time (Kampala)'),
        'Africa/Johannesburg' => __('South Africa Time'),
        'UTC' => __('UTC'),
    ];
    $sectionVars = compact(
        'control',
        'current',
        'errorBag',
        'inputId',
        'invalid',
        'previous',
        'hostNameIsOrganization',
        'showHostedBy',
        'dressCodeColors',
        'selectedTemplateId',
        'selectedTemplateName',
        'selectedTypeSlug',
        'cardWording',
        'enabledModules',
        'templates',
        'types',
        'hideTemplatePicker',
        'wizard',
        'timezoneValue',
        'timezoneOptions',
    );
@endphp

@once
    <style>
        .emca-dress-code-color {
            display: block;
            width: 2.5rem !important;
            min-width: 2.5rem !important;
            max-width: 2.5rem !important;
            height: 2.5rem !important;
            padding: 0.2rem;
            border: var(--bs-border-width, 1px) solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius, 0.375rem);
            background-color: var(--bs-body-bg, #fff);
            cursor: pointer;
            flex: 0 0 2.5rem;
        }

        .emca-dress-code-color-row {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            max-width: 100%;
            margin-bottom: 0.5rem;
        }

        .emca-dress-code-color-row output {
            flex: 0 0 auto;
            margin: 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            white-space: nowrap;
        }

        .emca-dress-code-color-row .btn {
            flex: 0 0 auto;
            margin-inline-start: 0;
        }

        .emca-template-search {
            position: relative;
        }

        .emca-template-search .form-control {
            padding-right: 2.75rem;
        }

        .emca-template-search-toggle {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 2.75rem;
            border: 0;
            background: transparent;
            color: var(--bs-secondary-color, #6c757d);
        }

        .emca-template-results {
            max-height: 16rem;
            margin-top: 0.25rem;
            overflow: auto;
            border: var(--bs-border-width, 1px) solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius, 0.375rem);
            background: var(--bs-body-bg, #fff);
        }

        .emca-template-results[hidden] {
            display: none !important;
        }

        .emca-template-choice {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
            padding: 0.5rem 0.75rem;
            border-bottom: var(--bs-border-width, 1px) solid var(--bs-border-color, #dee2e6);
            cursor: pointer;
        }

        .emca-template-choice:last-child {
            border-bottom: 0;
        }

        .emca-template-choice:has(input:checked) {
            background: var(--bs-primary-bg-subtle, #e7f1ff);
        }

        .emca-template-hover-preview {
            position: fixed;
            z-index: 2000;
            pointer-events: none;
            width: 9.5rem;
            padding: 0.5rem;
            border-radius: var(--bs-border-radius-lg, 0.5rem);
            background: var(--bs-body-bg, #fff);
            border: var(--bs-border-width, 1px) solid var(--bs-border-color, #dee2e6);
            box-shadow: 0 0.5rem 1.25rem rgba(15, 23, 42, 0.16);
        }

        .emca-template-hover-preview[hidden] {
            display: none !important;
        }

        .emca-template-hover-preview__card {
            aspect-ratio: 3 / 4;
            border-radius: 0.35rem;
            border: 1px solid rgba(15, 23, 42, 0.12);
            display: flex;
            align-items: flex-end;
            padding: 0.5rem;
            font-size: 0.65rem;
            line-height: 1.2;
            font-weight: 600;
        }

        /* Real card shown while hovering a template: the live preview copy is scaled down inside this box. */
        .emca-template-hover-preview__card.is-live {
            display: block;
            position: relative;
            aspect-ratio: auto;
            padding: 0;
            border: 0;
            overflow: hidden;
            background: transparent !important;
        }

        .emca-template-hover-preview__name {
            text-align: center;
            color: var(--bs-secondary-color, #6c757d);
        }

        /* Create-event layout styles live in create-modal.blade.php (#createEventModal). */

    </style>
@endonce

@if ($wizard)
    <section data-step-panel="1">
        <h3 class="h6 mb-3">{{ __('Event information') }}</h3>
        @include('events.partials.fields.basics', array_merge($sectionVars, ['requireStep' => true]))
    </section>

    <section data-step-panel="2" hidden>
        <h3 class="h6 mb-3">{{ __('Template and design') }}</h3>
        <p class="small text-body mb-2">{{ __('Pick a catalog card or one of your cards. The master template stays unchanged — edits you make later apply only to this event.') }}</p>
        <p class="small text-body-secondary mb-3">{{ __('After you save, open Edit invitation to fine-tune colours, artwork, and text positions for this invitation only.') }}</p>
        @include('events.partials.fields.template-picker', array_merge($sectionVars, [
            'confirmTemplateChange' => true,
        ]))
        <div class="border-top pt-3 mt-3">
            <h3 class="h6 mb-3">{{ __('Card wording') }}</h3>
            @include('events.partials.fields.card-wording', $sectionVars)
        </div>
    </section>

    <section data-step-panel="3" hidden>
        @include('events.partials.fields.rsvp-config', $sectionVars)
    </section>

    <section data-step-panel="4" hidden>
        @include('events.partials.fields.publish', array_merge($sectionVars, ['reviewStep' => true, 'packages' => $packages ?? collect()]))
        <p class="small text-body-secondary mb-0 mt-3">{{ __('After you save, add and manage guests on the Guests page. Fine-tune the card on Edit invitation — the live preview on the right is for guidance while you create.') }}</p>
    </section>
@else
    @include('events.partials.fields.basics', array_merge($sectionVars, ['requireStep' => false]))
    @include('events.partials.fields.card-wording', $sectionVars)
    @include('events.partials.fields.rsvp-config', $sectionVars)
    @include('events.partials.fields.template-picker', $sectionVars)
    @include('events.partials.fields.publish', $sectionVars)
@endif