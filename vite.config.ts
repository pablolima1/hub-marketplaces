import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { VitePWA } from 'vite-plugin-pwa';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        // SSR desativado: a hospedagem (HostGator compartilhada) não roda Node.
        inertia({ ssr: false }),
        react({ compiler: true }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
        // PWA: só gera o service worker (public/sw.js). O manifest vem da rota
        // /manifest.webmanifest (config/pwa.php). O cache é APENAS de assets
        // estáticos do build — nunca de HTML nem de respostas do Inertia.
        VitePWA({
            outDir: 'public',
            base: '/',
            scope: '/',
            buildBase: '/build/',
            manifest: false,
            injectRegister: false,
            registerType: 'autoUpdate',
            workbox: {
                globDirectory: 'public',
                globPatterns: [
                    'build/assets/**/*.{js,css,woff,woff2,svg,png,webp,ico}',
                    'icons/*.png',
                ],
                navigateFallback: null,
                runtimeCaching: [],
                cleanupOutdatedCaches: true,
                clientsClaim: true,
                skipWaiting: true,
            },
        }),
    ]),
    server: {
        // Dentro do Docker o Vite precisa escutar em 0.0.0.0, mas o navegador acessa via localhost.
        ...(process.env.VITE_IN_DOCKER
            ? { host: '0.0.0.0', hmr: { host: 'localhost' } }
            : {}),
        // Porta configurável (compose.yaml → VITE_PORT) para rodar vários projetos ao mesmo tempo.
        port: Number(process.env.VITE_PORT ?? 5173),
        strictPort: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
            'resources/js/types/generated.d.ts',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            // Arquivos gerados pelo Laravel Boost (regerados por `php artisan boost:update`)
            '.claude/skills/**',
            'CLAUDE.md',
            'boost.json',
            '.github/**',
            // Gerado por `php artisan typescript:transform`
            'resources/js/types/generated.d.ts',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
