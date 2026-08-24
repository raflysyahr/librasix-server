import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        outDir: 'public/build',
        manifest: false,
        cssCodeSplit: false,
        rollupOptions: {
            input: 'resources/css/app.css',
            output: {
                assetFileNames: 'assets/[name][extname]',
            },
        },
    },
    css: {
        postcss: './postcss.config.js',
    },
});
