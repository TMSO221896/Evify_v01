import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.js',
                'resources/css/proveedor-dashboard.css',
                'resources/js/proveedor-dashboard.js',
                'resources/js/servicios-wizard.js',
                'resources/js/servicios-crud.js',
                'resources/js/ui-modals.js',
                'resources/js/home.js',
                'resources/js/header-search.js',
                'resources/js/evify-categories.js',
                'resources/js/evify-map.js'
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
