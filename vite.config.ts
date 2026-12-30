import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import path from 'path';

export default defineConfig(() => {
    const envDir = path.resolve(__dirname, '.');

    return {
        plugins: [
            laravel({
                input: [
                    'resources/css/app.css',
                    'resources/css/dental.css',
                    'resources/css/dental-landing.css',
                    'resources/css/dashboard-enhancements.css',
                    'resources/css/ui-consistency.css',
                    'resources/js/app.js',
                    'resources/js/dashboard-enhancements.js',
                    'resources/js/analytics-dashboard/main.tsx',
                    'resources/js/voice-assistant-main.jsx',
                    'resources/js/dental/main.tsx',
                    'resources/js/dental-landing/main.tsx',
                ],
                refresh: true,
            }),
            react(),
        ],
        resolve: {
            alias: {
                '@': '/resources/js/analytics-dashboard',
            },
        },
        envDir: envDir,
        envPrefix: 'VITE_',
    };
});
