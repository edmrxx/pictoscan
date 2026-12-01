import '../css/app.css';
import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy-js';
import AppLayout from './Layouts/AppLayout.vue';
import GuestLayout from './Layouts/GuestLayout.vue';
import { showFlash } from './lib/alert';

const appName = import.meta.env.VITE_APP_NAME || 'App';

// Pages that use the guest layout. All other pages use AppLayout.
const guestPages = ['Auth/Login'];

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const page = pages[`./Pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return page;
    },
    layout: (name) => (guestPages.includes(name) ? GuestLayout : AppLayout),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue);

        app.mount(el);

        // Flash messages: first page load, then every successful visit.
        showFlash(props.initialPage);
        router.on('success', (event) => showFlash(event.detail.page));

        return app;
    },
    progress: {
        color: '#1B2845',
        showSpinner: false,
    },
});
