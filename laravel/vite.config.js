import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/theme.css',
                'resources/css/cabinet.css',
                'resources/css/map.css',
                'resources/css/panel.css',
                'resources/js/theme.js',
                'resources/js/map.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        host: '127.0.0.1',
    },
});
