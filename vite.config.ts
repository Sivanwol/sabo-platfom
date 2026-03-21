import { fileURLToPath, URL } from 'node:url';

import react from '@vitejs/plugin-react';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [
        wayfinder({
            command: 'test -x ./vendor/bin/sail && ./vendor/bin/sail artisan wayfinder:generate || php artisan wayfinder:generate',
            formVariants: true,
        }),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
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
