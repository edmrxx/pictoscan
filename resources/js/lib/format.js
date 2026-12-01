import { displayCents, toCents } from './vat';

/**
 * Money text from the server ("1785.71") to display text ("1,785.71").
 * @param {string|number|null} value
 */
export function formatMoney(value) {
    const cents = toCents(value);

    return cents === null ? '—' : displayCents(cents);
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/**
 * "2026-12-01" to "Dec 1, 2026". No time zone shift (the date is read as text).
 * @param {string|null} value
 */
export function formatDate(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    if (!match) {
        return value ?? '';
    }

    return `${MONTHS[Number(match[2]) - 1]} ${Number(match[3])}, ${match[1]}`;
}
