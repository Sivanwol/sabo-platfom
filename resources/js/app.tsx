import './bootstrap';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import posthog from 'posthog-js';
import type { ReactNode } from 'react';
import { createRoot } from 'react-dom/client';

import PlatformChrome from '@/Layouts/PlatformChrome';
import { configureEcho } from '@laravel/echo-react';

configureEcho({
    broadcaster: 'reverb',
});

const applicationName = import.meta.env.VITE_APP_NAME ?? 'Sabo';
const pages = import.meta.glob('./Pages/**/*.tsx');

if (import.meta.env.VITE_POSTHOG_KEY) {
    posthog.init(import.meta.env.VITE_POSTHOG_KEY, {
        api_host: import.meta.env.VITE_POSTHOG_HOST,
    });
}

createInertiaApp({
    title: (title: string) => `${title} | ${applicationName}`,
    resolve: async (name: string) => {
        const page = (await resolvePageComponent(`./Pages/${name}.tsx`, pages)) as {
            default: { layout?: (page: ReactNode) => ReactNode };
        };
        const component = page.default as { layout?: (page: ReactNode) => ReactNode };

        component.layout = component.layout ?? ((pageNode: ReactNode) => <PlatformChrome>{pageNode}</PlatformChrome>);

        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
