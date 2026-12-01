/*
 * Browser side of the AI invoice scan.
 * - Big photos are made smaller before upload (longest side 2000 px, JPEG 0.85).
 * - Requests use fetch with the X-XSRF-TOKEN header from the XSRF-TOKEN cookie
 *   (Laravel accepts it for CSRF protection).
 */

const MAX_EDGE = 2000;
const QUALITY = 0.85;

function xsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function headers() {
    return {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': xsrfToken(),
    };
}

/**
 * Make a big photo smaller. PDF and other files are not changed.
 * If anything fails, the original file is returned.
 * @param {File} file
 * @returns {Promise<File>}
 */
export async function prepareUpload(file) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || typeof createImageBitmap !== 'function') {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const longest = Math.max(bitmap.width, bitmap.height);

        if (longest <= MAX_EDGE) {
            bitmap.close?.();
            return file;
        }

        const scale = MAX_EDGE / longest;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);

        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', QUALITY));

        if (!blob) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

        return new File([blob], name, { type: 'image/jpeg' });
    } catch {
        return file;
    }
}

/**
 * Send the file to the scan endpoint.
 * @returns {Promise<{ ok: boolean, status: number, data: any }>}
 */
export async function sendScan(url, file, signal) {
    const body = new FormData();
    body.append('invoice', file);

    const response = await fetch(url, {
        method: 'POST',
        body,
        signal,
        credentials: 'same-origin',
        headers: headers(),
    });

    let data = null;
    try {
        data = await response.json();
    } catch {
        data = null;
    }

    return { ok: response.ok, status: response.status, data };
}

/**
 * Delete an unlinked scan ("Retake"). Errors are ignored: the daily prune
 * removes anything left.
 */
export async function deleteScan(url) {
    try {
        await fetch(url, { method: 'DELETE', credentials: 'same-origin', headers: headers() });
    } catch {
        // ignore
    }
}
