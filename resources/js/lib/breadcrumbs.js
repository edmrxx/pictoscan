/**
 * Breadcrumb trail for pages inside one branch:
 * Home / Business Accounts / {business_name} / Branches / {branch address} / Sales Revenue / ...tail
 *
 * @param {{ id: number, address: string, business_account: { id: number, business_name: string } }} branch
 * @param {Array<{ label: string, href?: string }>} tail
 */
export function branchTrail(branch, tail = []) {
    const account = branch.business_account;

    return [
        { label: 'Home', href: route('home') },
        { label: 'Business Accounts', href: route('business-accounts.index') },
        { label: account.business_name, href: route('business-accounts.branches.index', account.id) },
        { label: 'Branches', href: route('business-accounts.branches.index', account.id) },
        { label: branch.address, href: route('branches.sales-revenue.index', branch.id) },
        { label: 'Sales Revenue', href: route('branches.sales-revenue.index', branch.id) },
        ...tail,
    ];
}
