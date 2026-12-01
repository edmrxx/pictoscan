/**
 * Permission check for menu items and buttons.
 *
 * Phase 1: there are no permissions yet. An item with
 * permission = null is always allowed. Any other value is denied.
 * Phase 2 will connect this to the real user permissions.
 *
 * @param {string|null} permission
 * @returns {boolean}
 */
export function can(permission) {
    if (permission === null || permission === undefined) {
        return true;
    }

    return false;
}
