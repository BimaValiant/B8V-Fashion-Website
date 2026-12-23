import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                google('Plus Jakarta Sans', {
                    weights: [400, 500, 600],
                    variable: '--font-plus-jakarta-sans',
                    optimizedFallbacks: false,
                }),
                google('Space Grotesk', {
                    weights: [700],
                    variable: '--font-space-grotesk',
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
