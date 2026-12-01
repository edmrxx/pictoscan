import { KeyRound, LayoutDashboard, LogOut } from 'lucide-vue-next';

/*
 * The ONE source for the sidebar menu.
 *
 * Each item:
 *   label       Text in the sidebar.
 *   route       Named Laravel route (used with route()).
 *   icon        lucide-vue-next component.
 *   permission  Permission name, or null (Phase 1: always null).
 *   action      Optional. 'logout' runs the log-out flow instead of a link.
 */
export const menu = [
    {
        section: 'MAIN',
        items: [{ label: 'Dashboard', route: 'dashboard', icon: LayoutDashboard, permission: null }],
    },
    {
        section: 'SETTINGS',
        items: [{ label: 'Change Password', route: 'password.change', icon: KeyRound, permission: null }],
    },
    {
        section: 'SYSTEM',
        items: [{ label: 'Log Out', route: 'logout', icon: LogOut, permission: null, action: 'logout' }],
    },
];

export default menu;
