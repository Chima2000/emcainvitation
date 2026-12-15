/**
 * Live card frame shared by the New event window and the Edit invitation page.
 *
 * Keeps the card in a portrait frame that fits its stage, flips it between the
 * front and the back, and copies the card colours onto the back face.
 */
const designRatio = 360 / 560;

export const mountLivePreview = (root) => {
    if (!root || root.dataset.livePreviewReady === '1') {
        return;
    }

    root.dataset.livePreviewReady = '1';

    const stage = root.querySelector('[data-preview-stage]');
    const fitBox = root.querySelector('[data-preview-fit]');
    const scaler = root.querySelector('[data-preview-scaler]');
    const flipScene = root.querySelector('[data-preview-flip-scene]');
    const rotor = root.querySelector('[data-preview-rotor]');
    const flipButton = root.querySelector('[data-preview-flip]');
    const card = root.querySelector('[data-preview-card], [data-designer-preview]');
    const back = root.querySelector('[data-preview-back]');
    const backFace = root.querySelector('[data-preview-face="back"]');
    const form = root.closest('form') || document.querySelector('[data-card-designer]');
    const modal = root.closest('.modal');
    let frame = 0;

    const size = (element, width, height) => {
        if (!element) {
            return;
        }

        element.style.width = `${width}px`;
        element.style.height = `${height}px`;
        element.style.minHeight = `${height}px`;
    };

    const fit = () => {
        if (!stage || !fitBox || !scaler || !card || !flipScene) {
            return;
        }

        const stageWidth = stage.clientWidth;
        const stageHeight = stage.clientHeight;

        if (!stageWidth || !stageHeight) {
            return;
        }

        let height = stageHeight;
        let width = height * designRatio;

        if (width > stageWidth) {
            width = stageWidth;
            height = width / designRatio;
        }

        scaler.style.transform = 'none';
        [fitBox, scaler, flipScene, card, back, rotor].forEach((element) => size(element, width, height));
        rotor?.style.removeProperty('--preview-scale');
    };

    const syncBackPalette = () => {
        if (!card || !back) {
            return;
        }

        ['--jp-paper', '--jp-ink', '--jp-accent'].forEach((name) => {
            const value = card.style.getPropertyValue(name).trim();

            if (value) {
                back.style.setProperty(name, value);
            }
        });
    };

    // Wait for the form's own handlers to repaint the card before measuring or copying colours.
    const schedule = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => requestAnimationFrame(() => {
            syncBackPalette();
            fit();
        }));
    };

    const syncFlipButton = () => {
        if (!flipButton || !rotor) {
            return;
        }

        const flipped = rotor.classList.contains('is-flipped');

        flipButton.setAttribute('aria-pressed', flipped ? 'true' : 'false');
        flipButton.textContent = flipped
            ? (flipButton.dataset.labelFront || 'Show front')
            : (flipButton.dataset.labelBack || 'Show back');

        backFace?.setAttribute('aria-hidden', flipped ? 'false' : 'true');
    };

    const refresh = schedule;

    const toggleFlip = () => {
        if (!rotor) {
            return;
        }

        rotor.classList.toggle('is-flipped');
        syncFlipButton();
        schedule();
    };

    flipButton?.addEventListener('click', (event) => {
        event.preventDefault();
        toggleFlip();
    });

    // Tap/click the card to flip on phones; skip when dragging a text block.
    rotor?.addEventListener('click', (event) => {
        if (event.target.closest('[data-preview-flip], button, a, input, textarea, select, label')) {
            return;
        }

        if (event.target.closest('[data-card-slot], .is-dragging, [data-dragging="1"]')) {
            return;
        }

        toggleFlip();
    });

    form?.addEventListener('input', refresh);
    form?.addEventListener('change', refresh);
    card?.querySelectorAll('img').forEach((image) => image.addEventListener('load', schedule));

    if (stage && typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(schedule).observe(stage);
    }

    window.addEventListener('resize', schedule);
    modal?.addEventListener('shown.bs.modal', schedule);

    root.emcaLivePreview = { refresh, schedule };
    syncFlipButton();
    refresh();
};

export const setupLivePreviews = () => {
    document.querySelectorAll('[data-live-preview]').forEach((root) => mountLivePreview(root));
};
