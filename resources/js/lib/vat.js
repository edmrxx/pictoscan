/*
 * VAT for VAT-inclusive amounts. Same formula as App\Services\VatCalculator.
 * Used only for the live preview. The server is the source of truth.
 *
 * Keep this file free of imports so Node can test it (npm run test:js).
 */

/** Allowed money text after commas are removed: up to 9 digits, up to 2 decimals. */
export const MONEY_PATTERN = /^\d{1,9}(\.\d{1,2})?$/;

/** 999,999,999.99 in cents. */
export const MAX_CENTS = 99999999999;

/**
 * Remove commas and spaces from money text.
 * @param {string|number|null|undefined} value
 * @returns {string}
 */
export function cleanMoney(value) {
    return String(value ?? '')
        .replace(/[,\s]/g, '')
        .trim();
}

/**
 * Money text to integer cents. Returns null when the text is not a valid amount.
 * @param {string|number|null|undefined} value
 * @returns {number|null}
 */
export function toCents(value) {
    const text = cleanMoney(value);

    if (text === '' || !MONEY_PATTERN.test(text)) {
        return null;
    }

    return Math.round(Number(text) * 100);
}

/**
 * VAT part of a VAT-inclusive amount, in cents, rounded half up.
 * @param {number} afterCents
 * @param {number} rate whole percent, for example 12
 */
export function vatCents(afterCents, rate) {
    return Math.floor((2 * afterCents * rate + (100 + rate)) / (2 * (100 + rate)));
}

/**
 * Cents to a 2-decimal string, for example 178571 -> "1785.71".
 * @param {number} cents
 */
export function formatCents(cents) {
    const whole = Math.floor(cents / 100);
    const part = String(cents % 100).padStart(2, '0');

    return `${whole}.${part}`;
}

/**
 * Cents to display text with a thousands separator, for example 178571 -> "1,785.71".
 * @param {number} cents
 */
export function displayCents(cents) {
    const whole = Math.floor(cents / 100)
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const part = String(cents % 100).padStart(2, '0');

    return `${whole}.${part}`;
}

/**
 * @param {string|number} gross
 * @param {string|number} discount  empty means 0
 * @param {number} rate whole percent
 * @returns {{ valid: boolean, error: string|null, amount_after_discount: string|null, total_vat: string|null, net_of_vat: string|null, cents: { after: number, vat: number, net: number }|null }}
 */
export function calculate(gross, discount, rate) {
    const invalid = (error) => ({
        valid: false,
        error,
        amount_after_discount: null,
        total_vat: null,
        net_of_vat: null,
        cents: null,
    });

    const grossCents = toCents(gross);
    const discountCents = cleanMoney(discount) === '' ? 0 : toCents(discount);
    const rateNumber = Number(rate);

    if (grossCents === null) {
        return invalid('gross_amount');
    }

    if (discountCents === null) {
        return invalid('discount');
    }

    if (!Number.isInteger(rateNumber) || rateNumber < 0 || rateNumber > 100) {
        return invalid('vat_rate');
    }

    if (discountCents > grossCents) {
        return invalid('discount_more_than_gross');
    }

    const after = grossCents - discountCents;
    const vat = vatCents(after, rateNumber);
    const net = after - vat;

    return {
        valid: true,
        error: null,
        amount_after_discount: formatCents(after),
        total_vat: formatCents(vat),
        net_of_vat: formatCents(net),
        cents: { after, vat, net },
    };
}
