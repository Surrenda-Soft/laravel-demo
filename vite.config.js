/**
 * Vite Configuration for Laravel 13 + Tailwind CSS v4 + Docker
 *
 * - `laravel-vite-plugin` compiles our CSS/JS entry points into `public/build/`
 *   and generates `public/build/manifest.json` so `@vite(...)` in Blade knows
 *   which hashed asset URLs to load.
 * - `@tailwindcss/vite` integrates Tailwind v4 directly into Vite's build pipeline
 *   without needing a separate `tailwind.config.js` or PostCSS config.
 * - `server` binds to `0.0.0.0:5173` inside the Docker container while telling
 *   HMR (Hot Module Replacement) to connect back via `localhost` from your browser.
 */
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        port: 5173,
        hmr: {
            host: 'localhost',
        },
    },
    test: {
        environment: 'node',
    },
});
