import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/merch-manager.css', 'resources/js/merch-manager.js', 'resources/css/app.css', 'resources/css/features/store-official-merch.css', 'resources/js/app.js', 'resources/js/features/analytics.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
