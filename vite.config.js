
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'
import path from 'path'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'
import { VitePWA } from 'vite-plugin-pwa'

export default defineConfig({
    plugins: [
        AutoImport({
            imports: ['vue'],
            dts: 'resources/js/types/auto-imports.d.ts',
        }),

        Components({
            dirs: ['resources/js/components/lib'],
            extensions: ['vue'],
            dts: 'resources/js/types/components.d.ts',
        }),

        laravel({
            input: [
                'resources/js/entrypoint/app.js',
                'resources/js/entrypoint/login.js',
            ],
            refresh: true,
        }),

        vue({
            template: {
                compilerOptions: {
                    isCustomElement: (tag) => tag === 'altcha-widget',
                },
            },
        }),

        tailwindcss(),

        VitePWA({
            strategies: 'injectManifest',

            srcDir: 'resources/js',
            filename: 'service-worker.js',
            outDir: 'public',

            registerType: 'autoUpdate',
            injectRegister: false,
            manifest: false,

            injectManifest: {
                rollupFormat: 'iife',

                globDirectory: 'public',

                globPatterns: [
                    'build/**/*.{js,css,woff,woff2,png,svg,webp,ico}',
                    'offline.html',
                ],

                globIgnores: [
                    '**/*.map',
                ],
            },
        }),
    ],

    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js'),
        },
    },
})
