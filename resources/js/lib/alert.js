import Swal from 'sweetalert2';

/*
 * Global SweetAlert2 standard.
 * Use these helpers everywhere. Do not call Swal directly in pages.
 * All text is set with the "text" or "title" option (plain text, no HTML).
 */

const COLORS = {
    primary: '#1B2845',
    danger: '#DC3545',
    cancel: '#6B7280',
};

const base = Swal.mixin({
    customClass: { popup: 'app-swal' },
    buttonsStyling: true,
    confirmButtonColor: COLORS.primary,
    cancelButtonColor: COLORS.cancel,
    showClass: { popup: 'swal2-show' },
});

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: true,
    timer: 3500,
    timerProgressBar: true,
    customClass: { popup: 'app-toast' },
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

/**
 * Small notice in the top-right corner.
 * @param {'success'|'error'|'warning'|'info'} type
 * @param {string} message
 * @param {string} [text]
 */
export function toast(type, message, text) {
    return Toast.fire({ icon: type, title: message, text });
}

/**
 * Ask the user to confirm an action.
 * @returns {Promise<boolean>} true when the user confirms
 */
export async function confirm({
    title = 'Are you sure?',
    text = '',
    confirmText = 'Yes, continue',
    cancelText = 'Cancel',
    danger = false,
} = {}) {
    const result = await base.fire({
        icon: danger ? 'warning' : 'question',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        confirmButtonColor: danger ? COLORS.danger : COLORS.primary,
        reverseButtons: true,
        focusCancel: true,
    });

    return result.isConfirmed === true;
}

export function success(title, text = '') {
    return base.fire({ icon: 'success', title, text });
}

export function error(title, text = '') {
    return base.fire({ icon: 'error', title, text });
}

/**
 * Show Laravel validation errors as one toast.
 * @param {Record<string, string|string[]>} errors
 */
export function validationErrors(errors) {
    const messages = Object.values(errors || {})
        .flat()
        .filter(Boolean);

    if (messages.length === 0) {
        return;
    }

    const more = messages.length - 1;

    return toast(
        'error',
        messages[0],
        more > 0 ? `${more} more field${more > 1 ? 's' : ''} need${more > 1 ? '' : 's'} attention.` : undefined,
    );
}

export function sessionExpired() {
    return base.fire({
        icon: 'warning',
        title: 'Session expired',
        text: 'Your session expired. Please sign in again.',
        confirmButtonText: 'OK',
    });
}

/**
 * Show the flash messages that Laravel shares through Inertia.
 * @param {object} page Inertia page object
 */
export function showFlash(page) {
    const flash = page?.props?.flash ?? {};

    if (flash.session_expired) {
        sessionExpired();
        return;
    }

    if (flash.error) {
        toast('error', flash.error);
    } else if (flash.warning) {
        toast('warning', flash.warning);
    } else if (flash.success) {
        toast('success', flash.success);
    }
}

export default { toast, confirm, success, error, validationErrors, sessionExpired, showFlash };
