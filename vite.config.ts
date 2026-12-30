import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

// Vitest resolves this config the way a dev server would, so the Laravel plugin refuses to
// load in CI. Tests start no HMR server, and they still need the plugin's `@` alias.
if (process.env.VITEST) {
    process.env.LARAVEL_BYPASS_ENV_CHECK = '1';
}

export default defineConfig(({ command }) => ({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            // The plugin deletes public/fonts-manifest.dev.json when its process exits, so a test
            // run would take the fonts away from a dev server that is still using them.
            fonts: process.env.VITEST
                ? []
                : [
                      bunny('Domine', {
                          weights: [400],
                          preload: [{ weight: 400 }],
                      }),
                      bunny('Roboto', {
                          weights: [400, 500, 600, 700],
                          preload: [{ weight: 400 }],
                      }),
                  ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
    ]),
    // Bundle every dependency into bootstrap/ssr/ssr.js, so the production image can run the
    // SSR server with Node alone, without shipping node_modules. Only when building: the dev
    // server cannot evaluate CommonJS packages such as Vue unless Node loads them itself.
    ssr: {
        noExternal: command === 'build' ? true : undefined,
    },
    // `vp test`: unit tests for the storefront's plain TypeScript (sync logic, money). They
    // stub the few browser APIs they touch, so they run in Node without a DOM library.
    test: {
        include: ['resources/js/**/*.test.ts'],
        environment: 'node',
        restoreMocks: true,
        unstubGlobals: true,
    },
    server: {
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
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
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
            '.github/**',
            'composer.json',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
}));
