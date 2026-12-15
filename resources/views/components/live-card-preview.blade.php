@props([
    'label' => __('Live preview'),
    'ariaLabel' => __('Live invitation preview'),
])

@once
<style>
        /*
         * Live card preview shared by the New event window and the Edit invitation page:
         * a fixed portrait frame, a front/back flip and dense type so long wording fits.
         */
        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-toolbar {
            flex: 0 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            margin-top: 0.75rem;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview-pane__label {
            margin: 0;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 650;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.9);
            background: rgba(15, 23, 42, 0.35);
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-stage {
            position: relative;
            flex: 1 1 auto;
            min-height: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: visible;
            background: transparent;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-fit {
            position: relative;
            height: 100%;
            overflow: visible;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-scaler {
            height: 100%;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-flip {
            position: relative;
            height: 100%;
            perspective: 2200px;
            -webkit-perspective: 2200px;
            perspective-origin: 50% 50%;
            -webkit-perspective-origin: 50% 50%;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-rotor {
            position: relative;
            width: 100%;
            height: 100%;
            transform-style: preserve-3d;
            -webkit-transform-style: preserve-3d;
            transform-origin: center center;
            -webkit-transform-origin: center center;
            transition: transform 0.7s cubic-bezier(0.4, 0.05, 0.2, 1);
            -webkit-transition: -webkit-transform 0.7s cubic-bezier(0.4, 0.05, 0.2, 1);
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            touch-action: manipulation;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-rotor.is-flipped {
            transform: rotateY(180deg);
            -webkit-transform: rotateY(180deg);
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-face {
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-face--front {
            position: relative;
            height: 100%;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-preview-face--back {
            position: absolute;
            inset: 0;
            transform: rotateY(180deg) translateZ(0);
            -webkit-transform: rotateY(180deg) translateZ(0);
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview {
            width: 100%;
            height: 100%;
            margin: 0;
            border-radius: 0.85rem;
            box-shadow: 0 22px 50px -16px rgba(0, 0, 0, 0.55);
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__body {
            min-height: 100%;
            height: 100%;
            gap: 0.32rem;
            padding-top: 2.6rem;
            padding-bottom: 2rem;
        }

        /* Dense type so formal multi-line wording (sendoff-style) fits the preview frame. */
        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__kicker {
            font-size: 1.2rem;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__title {
            font-size: 1.15rem;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__headline {
            font-size: 1rem;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__hosts,
        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__guest,
        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__details {
            font-size: 0.72rem;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__invite,
        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__message,
        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__closing {
            font-size: 0.68rem;
            line-height: 1.28;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__guest-titles,
        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview:not(.jp-card--placed) .jp-card__contact {
            font-size: 0.6rem;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview-back {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            width: 100%;
            height: 100%;
            min-height: 100%;
            padding: 2rem 1.5rem;
            border-radius: 0.85rem;
            background: var(--jp-paper, #fffaf5);
            color: var(--jp-ink, #1f1f1f);
            box-shadow: 0 22px 50px -16px rgba(0, 0, 0, 0.55);
            text-align: center;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview-back__mark {
            width: 8.5rem;
            height: 8.5rem;
            border-radius: 0.75rem;
            border: 1px dashed color-mix(in srgb, var(--jp-ink, #1f1f1f) 35%, transparent);
            background:
                linear-gradient(45deg, transparent 46%, color-mix(in srgb, var(--jp-ink, #1f1f1f) 18%, transparent) 46% 54%, transparent 54%),
                linear-gradient(-45deg, transparent 46%, color-mix(in srgb, var(--jp-ink, #1f1f1f) 18%, transparent) 46% 54%, transparent 54%),
                #fff;
            display: grid;
            place-items: center;
            font-size: 0.7rem;
            font-weight: 650;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: color-mix(in srgb, var(--jp-ink, #1f1f1f) 55%, transparent);
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview-back__serial {
            margin: 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: 0.08em;
        }

        :is(#createEventModal, #emcaDesignForm) .emca-create-event-preview-back__hint {
            margin: 0;
            max-width: 14rem;
            font-size: 0.85rem;
            line-height: 1.4;
            opacity: 0.8;
        }

        @media (prefers-reduced-motion: reduce) {
            :is(#createEventModal, #emcaDesignForm) .emca-create-preview-rotor {
                transition: none;
                -webkit-transition: none;
            }
        }

        /* Design page preview sits on a light surface — keep the chip readable. */
        #emcaDesignForm .emca-create-event-preview-pane__label {
            color: var(--bs-body-color);
            background: var(--bs-secondary-bg);
        }

        @media (max-width: 575.98px) {
            :is(#createEventModal, #emcaDesignForm) .emca-create-preview-toolbar {
                gap: 0.35rem;
            }

            :is(#createEventModal, #emcaDesignForm) .emca-create-preview-toolbar .btn {
                font-size: 0.75rem;
            }
        }
</style>
@endonce

<aside class="emca-create-event-preview-pane" aria-label="{{ $ariaLabel }}" data-live-preview {{ $attributes }}>
    <div class="emca-create-preview-stage" data-preview-stage>
        <div class="emca-create-preview-fit" data-preview-fit>
            <div class="emca-create-preview-scaler" data-preview-scaler>
                <div class="emca-create-preview-flip" data-preview-flip-scene>
                    <div class="emca-create-preview-rotor" data-preview-rotor>
                        <div class="emca-create-preview-face emca-create-preview-face--front" data-preview-face="front">
                            {{ $slot }}
                        </div>
                        <div class="emca-create-preview-face emca-create-preview-face--back" data-preview-face="back" aria-hidden="true">
                            <div class="emca-create-event-preview-back" data-preview-back>
                                <div class="emca-create-event-preview-back__mark" aria-hidden="true">{{ __('QR') }}</div>
                                <p class="emca-create-event-preview-back__serial">EM-000000</p>
                                <p class="emca-create-event-preview-back__hint">{{ __('Guest name and door code appear here on the real card.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="emca-create-preview-toolbar">
        <p class="emca-create-event-preview-pane__label">{{ $label }}</p>
        {{ $actions ?? '' }}
        <button
            type="button"
            class="btn btn-sm btn-light"
            data-preview-flip
            data-label-front="{{ __('Show front') }}"
            data-label-back="{{ __('Show back') }}"
            aria-pressed="false"
        >{{ __('Show back') }}</button>
    </div>
</aside>