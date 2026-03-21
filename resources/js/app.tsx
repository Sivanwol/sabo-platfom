import './bootstrap';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import posthog from 'posthog-js';
import { createRoot } from 'react-dom/client';

const applicationName = import.meta.env.VITE_APP_NAME ?? 'Sabo';
const pages = import.meta.glob('./Pages/**/*.tsx');

if (import.meta.env.VITE_POSTHOG_KEY) {
    posthog.init(import.meta.env.VITE_POSTHOG_KEY, {
        api_host: import.meta.env.VITE_POSTHOG_HOST,
    });
}

createInertiaApp({
    title: (title: string) => `${title} | ${applicationName}`,
    resolve: (name: string) =>
        resolvePageComponent(`./Pages/${name}.tsx`, pages),
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
