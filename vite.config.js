import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    build: {
        rollupOptions: {
            output: {
                assetFileNames: asset => asset.name === 'pdf.worker.min.mjs'
                    ? 'assets/pdf.worker-[hash].js'
                    : 'assets/[name]-[hash][extname]',
            },
        },
    },
    experimental: {
        renderBuiltUrl(filename, { hostType }) {
            if (hostType === 'js' && filename.startsWith('assets/pdf.worker-')) {
                return { relative: true };
            }
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/shell.css', 'resources/js/app.js', 'resources/js/insurer-preview.js', 'resources/css/photo.css', 'resources/js/photo/capture.js'],
            refresh: true,
        }),
    ],
});
