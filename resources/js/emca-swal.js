import Swal from 'sweetalert2';
import '../css/emca-swal.css';

/**
 * The one place every alert and confirmation in the system goes through.
 * Labels come from window.emcaSwalText (rendered from the translation files by the layouts).
 */
const label = (key, fallback) => window.emcaSwalText?.[key] ?? fallback;

// The buttons are the system's own Bootstrap buttons, coloured by emca-swal.css.
// Alert/confirm buttons stay text-only; other app buttons keep their icons.
const themed = Swal.mixin({
    customClass: {
        container: 'emca-swal-container',
        popup: 'emca-swal',
        actions: 'emca-swal__actions',
        confirmButton: 'btn btn-primary',
        denyButton: 'btn btn-outline-primary',
        cancelButton: 'btn btn-light',
    },
    buttonsStyling: false,
    reverseButtons: true,
    returnFocus: true,
});

const toastBase = themed.mixin({
    toast: true,
    position: 'bottom-start',
    showConfirmButton: false,
    timer: 5200,
    timerProgressBar: true,
    showClass: {
        popup: 'emca-swal-toast-in',
    },
    hideClass: {
        popup: 'emca-swal-toast-out',
    },
    customClass: {
        container: 'emca-swal-container emca-swal-container--toast',
        popup: 'emca-swal emca-swal--toast',
        actions: 'emca-swal__actions',
        confirmButton: 'btn btn-primary',
        denyButton: 'btn btn-outline-primary',
        cancelButton: 'btn btn-light',
    },
    didOpen: (toastEl) => {
        toastEl.addEventListener('mouseenter', Swal.stopTimer);
        toastEl.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

// Bootstrap modals trap focus; showing the confirm inside the open modal keeps its buttons usable.
const alertTarget = () => document.querySelector('.modal.show') ?? 'body';

// Callers pass optional values as undefined; those must not wipe out the defaults.
const withoutUndefined = (options) => Object.fromEntries(
    Object.entries(options).filter(([, value]) => value !== undefined),
);

const toastTone = (icon) => {
    if (icon === 'success') {
        return 'success';
    }

    if (icon === 'error') {
        return 'error';
    }

    if (icon === 'warning') {
        return 'warning';
    }

    return 'info';
};

window.emcaSwal = themed;

/**
 * Bottom-left toast for success / error / info. Pauses the timer while the pointer is over it.
 *
 * @param {{ title?: string, text?: string, icon?: string }} options
 */
window.emcaToast = (options = {}) => {
    const icon = options.icon || 'success';
    const tone = toastTone(icon);

    return toastBase.fire({
        icon,
        ...withoutUndefined(options),
        customClass: {
            container: 'emca-swal-container emca-swal-container--toast',
            popup: `emca-swal emca-swal--toast emca-swal--toast-${tone}`,
            actions: 'emca-swal__actions',
            confirmButton: 'btn btn-primary',
            denyButton: 'btn btn-outline-primary',
            cancelButton: 'btn btn-light',
        },
    });
};

/**
 * Non-confirm notices also use the bottom toast (success green, error red).
 *
 * @param {{ title?: string, text?: string, icon?: string }} options
 */
window.emcaAlert = (options = {}) => window.emcaToast({
    icon: 'info',
    ...withoutUndefined(options),
});

/**
 * Asks the user to confirm. Resolves to true only when they press the confirm button.
 *
 * @param {{ title?: string, text?: string, confirmButtonText?: string, cancelButtonText?: string, icon?: string, target?: HTMLElement|string }} options
 * @returns {Promise<boolean>}
 */
window.emcaConfirm = async (options = {}) => {
    const confirmText = options.confirmButtonText || label('confirm', 'Yes, continue');
    const cancelText = options.cancelButtonText || label('cancel', 'Cancel');
    const { target: targetOption, ...rest } = options;

    const result = await themed.fire({
        icon: 'warning',
        title: label('confirmTitle', 'Please confirm'),
        showCancelButton: true,
        focusCancel: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        target: targetOption ?? alertTarget(),
        ...withoutUndefined({
            ...rest,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
        }),
    });

    return result.isConfirmed;
};

const showFlashMessages = () => {
    document.querySelectorAll('[data-emca-swal]').forEach((node) => {
        if (node.dataset.emcaSwalFired === '1') {
            return;
        }

        node.dataset.emcaSwalFired = '1';

        const text = node.textContent.trim();
        const icon = node.dataset.emcaSwalIcon || 'info';

        node.hidden = true;

        window.emcaToast({
            icon,
            title: node.dataset.emcaSwalTitle || undefined,
            text: text === '' ? undefined : text,
        });
    });
};

/**
 * <form data-emca-confirm="Question?" data-emca-confirm-title="..." data-emca-confirm-ok="..."> asks first.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || ! form.dataset.emcaConfirm || form.dataset.emcaConfirmed === '1') {
        return;
    }

    event.preventDefault();

    const submitter = event.submitter instanceof HTMLElement && form.contains(event.submitter) ? event.submitter : undefined;

    window.emcaConfirm({
        title: form.dataset.emcaConfirmTitle || undefined,
        text: form.dataset.emcaConfirm,
        confirmButtonText: form.dataset.emcaConfirmOk || undefined,
        cancelButtonText: form.dataset.emcaConfirmCancel || undefined,
    }).then((confirmed) => {
        if (! confirmed) {
            return;
        }

        form.dataset.emcaConfirmed = '1';
        form.requestSubmit(submitter);
        delete form.dataset.emcaConfirmed;
    });
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', showFlashMessages);
} else {
    showFlashMessages();
}

document.addEventListener('emca:page-load', showFlashMessages);
