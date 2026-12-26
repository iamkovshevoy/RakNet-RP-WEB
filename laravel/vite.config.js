// Builds the own styles and scripts: npm run dev while working, npm run build before the hosting. See docs/frontend.md.
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            // Files that pages take through @vite. What they import themselves is not listed here.
            input: [
                'resources/css/cabinet-libraries.css',
                'resources/css/cabinet-tables.css',
                'resources/css/cabinet.css',
                'resources/css/map.css',
                'resources/css/panel-libraries.css',
                'resources/css/panel-tables.css',
                'resources/css/panel.css',
                'resources/css/theme.css',
                'resources/js/cabinet-tables.js',
                'resources/js/cabinet.js',
                'resources/js/keypad.js',
                'resources/js/map.js',
                'resources/js/panel-tables.js',
                'resources/js/panel.js',
                'resources/js/theme.js',
            ],
            // In the dev mode the page also reloads after a change of a template
            refresh: true,
        }),
    ],
    // The dev server is open only for this computer
    server: {
        host: '127.0.0.1',
    },
});
