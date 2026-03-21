import type axios from 'axios';

interface ImportMetaEnv {
    readonly VITE_APP_NAME?: string;
    readonly VITE_POSTHOG_HOST?: string;
    readonly VITE_POSTHOG_KEY?: string;
}

interface ImportMeta {
    readonly env: ImportMetaEnv;
}

declare global {
    interface Window {
        axios: typeof axios;
    }
}

export {};
