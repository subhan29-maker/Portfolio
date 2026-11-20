import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';

export default defineConfig({
    plugins: [
        laravel({
            // The public site and the admin dashboard are two entry points
            // sharing one stylesheet pipeline: admin.css starts from the same
            // design tokens so both halves of the application look related.
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/admin.css', 'resources/js/admin.js'],
            refresh: true,
            fonts: [
                bunny('Bricolage Grotesque', {
                    alias: 'display',
                    variable: '--font-display',
                    weights: [400, 500, 600, 700, 800],
                }),
                bunny('Manrope', {
                    alias: 'body',
                    variable: '--font-body',
                    weights: [300, 400, 500, 600, 700],
                }),
                bunny('JetBrains Mono', {
                    alias: 'mono',
                    variable: '--font-mono',
                    weights: [400, 500],
                }),
                bunny('Instrument Serif', {
                    alias: 'serif',
                    variable: '--font-serif',
                    weights: [400],
                    styles: ['normal', 'italic'],
                }),
            ],
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
