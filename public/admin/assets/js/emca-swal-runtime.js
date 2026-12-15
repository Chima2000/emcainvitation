/**
 * Classic SweetAlert runtime so confirms work even when Vite modules are slow or missing.
 * Vite's resources/js/emca-swal.js may overwrite these with the same API later.
 */
(function () {
    'use strict';

    if (typeof window.Swal === 'undefined') {
        return;
    }

    const label = (key, fallback) => window.emcaSwalText?.[key] ?? fallback;

    const themed = window.Swal.mixin({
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
            toastEl.addEventListener('mouseenter', window.Swal.stopTimer);
            toastEl.addEventListener('mouseleave', window.Swal.resumeTimer);
        },
    });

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

    const alertTarget = () => document.querySelector('.modal.show') ?? 'body';

    window.emcaSwal = themed;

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

    window.emcaAlert = (options = {}) => window.emcaToast({
        icon: 'info',
        ...withoutUndefined(options),
    });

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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', showFlashMessages);
    } else {
        showFlashMessages();
    }

    document.addEventListener('emca:page-load', showFlashMessages);
})();
