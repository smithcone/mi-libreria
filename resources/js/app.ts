import '../css/app.css';

import ThemeCustomizer from '@/components/ThemeCustomizer.vue';
import {
    createInertiaApp,
} from '@inertiajs/vue3';

import {
    resolvePageComponent,
} from 'laravel-vite-plugin/inertia-helpers';

import type {
    DefineComponent,
} from 'vue';

import {
    createApp,
    Fragment,
    h,
    Suspense,
} from 'vue';

import {
    initializeTheme,
} from './composables/useAppearance';

/*
|--------------------------------------------------------------------------
| Apariencia
|--------------------------------------------------------------------------
|
| Se inicializa ANTES de montar Vue para reducir el cambio visual
| entre el tema guardado y el tema inicial.
|
*/
initializeTheme();

const appName =
    import.meta.env.VITE_APP_NAME ||
    'Laravel';

createInertiaApp({
    title: (title) =>
        title
            ? `${title} - ${appName}`
            : appName,

    resolve: async (name) => {
        try {
            const page =
                await resolvePageComponent(
                    `./pages/${name}.vue`,
                    import.meta.glob<DefineComponent>(
                        './pages/**/*.vue',
                    ),
                );

            return page;
        } catch (error) {
            console.error(
                `Error loading page ${name}:`,
                error,
            );

            throw error;
        }
    },

    setup({
        el,
        App,
        props,
        plugin,
    }) {
        const app = createApp({
            render: () =>
                h(
                    Suspense,
                    null,
                    {
                        default: () =>
                            h(
                                Fragment,
                                null,
                                [
                                    h(
                                        App,
                                        props,
                                    ),

                                    /*
                                     * Este componente queda
                                     * disponible GLOBALMENTE:
                                     *
                                     * - Welcome
                                     * - Login
                                     * - Registro
                                     * - OTP
                                     * - Dashboard
                                     * - Catálogo
                                     * - QR
                                     * - etc.
                                     */
                                    h(
                                        ThemeCustomizer,
                                    ),
                                ],
                            ),

                        fallback: () =>
                            h(
                                'div',
                                {
                                    class:
                                        'loading',
                                },
                                'Loading...',
                            ),
                    },
                ),
        });

        app.use(plugin).mount(el);

        app.config.errorHandler = (
            error,
            vm,
            info,
        ) => {
            console.error(
                'Vue Error:',
                error,
            );

            console.error(
                'Component:',
                vm,
            );

            console.error(
                'Info:',
                info,
            );
        };

        return app;
    },

    progress: {
        color: '#4B5563',
        delay: 250,
        includeCSS: true,
        showSpinner: true,
    },
});