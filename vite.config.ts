import { fileURLToPath, URL } from 'node:url';

import react from '@vitejs/plugin-react';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [
        wayfinder({
            command: "sh -c 'if [ -f /.dockerenv ]; then php artisan wayfinder:generate \"$@\"; elif test -x ./vendor/bin/sail; then ./vendor/bin/sail artisan wayfinder:generate \"$@\"; else php artisan wayfinder:generate \"$@\"; fi' wayfinder",
            formVariants: true,
        }),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts', 'resources/js/filament/feature-toggle-preview.tsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    test: {
        environment: 'jsdom',
        include: ['resources/js/**/*.test.ts', 'resources/js/**/*.test.tsx'],
        setupFiles: ['resources/js/test/setup.ts'],
    },
});
