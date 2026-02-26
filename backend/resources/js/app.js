import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy/dist/index.js';
import axios from 'axios';
import i18n from './i18n';
import { vClickOutside } from './directives/clickOutside';

const appName = import.meta.env.VITE_APP_NAME || 'C2 Command & Control';

// Configure axios for authenticated requests
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;

// Add CSRF token to all axios requests (API calls)
const csrfMeta = document.head.querySelector('meta[name="csrf-token"]');
if (csrfMeta) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfMeta.content;
} else {
    console.error('CSRF token not found');
}

// Inertia v2 uses the native Fetch API instead of axios, so it does NOT
// inherit the axios X-CSRF-TOKEN default. Inject the token into every
// Inertia navigation (POST /logout, form submissions, etc.) via the
// before event so Laravel's VerifyCsrfToken middleware accepts them.
router.on('before', (event) => {
    const meta = document.head.querySelector('meta[name="csrf-token"]');
    if (meta) {
        event.detail.visit.headers['X-CSRF-TOKEN'] = meta.content;
    }
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue, props.initialPage.props.ziggy)
            .use(i18n)
            .directive('click-outside', vClickOutside)
            .mount(el);
    },
    progress: {
        color: '#3b82f6',
    },
});
