import {
    router,
    usePage,
} from '@inertiajs/vue3';

import {
    computed,
    onMounted,
    ref,
    watch,
} from 'vue';


/*
|--------------------------------------------------------------------------
| Tipos
|--------------------------------------------------------------------------
*/

export type Appearance =
    | 'light'
    | 'dark'
    | 'system';


export type Palette =
    | 'library'
    | 'ocean'
    | 'rose'
    | 'lavender'
    | 'forest'
    | 'parchment'
    | 'neutral'
    | 'burgundy'
    | 'turquoise'
    | 'custom';


export interface ThemePreferences {
    appearance: Appearance;
    palette: Palette;
    customPrimary: string;
    customSecondary: string;
}


/*
|--------------------------------------------------------------------------
| Paletas disponibles
|--------------------------------------------------------------------------
*/

export const paletteOptions = [
    {
        value: 'library',
        label: 'Biblioteca',
        description: 'Azul y verde académico',
        colors: [
            '#2563eb',
            '#16a34a',
        ],
    },

    {
        value: 'ocean',
        label: 'Océano',
        description: 'Azules y celestes',
        colors: [
            '#0284c7',
            '#0891b2',
        ],
    },

    {
        value: 'rose',
        label: 'Rosa Literario',
        description: 'Rosados suaves',
        colors: [
            '#e11d48',
            '#db2777',
        ],
    },

    {
        value: 'lavender',
        label: 'Lavanda',
        description: 'Violetas creativos',
        colors: [
            '#7c3aed',
            '#c026d3',
        ],
    },

    {
        value: 'forest',
        label: 'Bosque',
        description: 'Verdes naturales',
        colors: [
            '#059669',
            '#0d9488',
        ],
    },

    {
        value: 'parchment',
        label: 'Pergamino',
        description: 'Ámbar y tonos cálidos',
        colors: [
            '#d97706',
            '#ea580c',
        ],
    },

    {
        value: 'neutral',
        label: 'Neutro',
        description: 'Grises elegantes',
        colors: [
            '#475569',
            '#71717a',
        ],
    },

    {
        value: 'burgundy',
        label: 'Borgoña',
        description: 'Rojo editorial',
        colors: [
            '#9f1239',
            '#be123c',
        ],
    },

    {
        value: 'turquoise',
        label: 'Turquesa',
        description: 'Turquesa y cyan',
        colors: [
            '#0d9488',
            '#0891b2',
        ],
    },

    {
        value: 'custom',
        label: 'Personalizada',
        description: 'Escoge tus colores',
        colors: [
            '#2563eb',
            '#ec4899',
        ],
    },
] as const;


/*
|--------------------------------------------------------------------------
| Estado global
|--------------------------------------------------------------------------
*/

const appearance =
    ref<Appearance>('system');

const palette =
    ref<Palette>('library');

const customPrimary =
    ref('#2563eb');

const customSecondary =
    ref('#ec4899');


const DEFAULT_PREFERENCES:
    ThemePreferences = {

    appearance: 'system',
    palette: 'library',
    customPrimary: '#2563eb',
    customSecondary: '#ec4899',
};


const CUSTOM_PROPERTIES = [
    '--primary',
    '--primary-foreground',
    '--secondary',
    '--secondary-foreground',
    '--ring',
    '--sidebar-primary',
    '--sidebar-primary-foreground',
    '--chart-1',
    '--chart-2',
];


/*
|--------------------------------------------------------------------------
| Cookies
|--------------------------------------------------------------------------
*/

const setCookie = (
    name: string,
    value: string,
    days = 365,
) => {

    if (
        typeof document === 'undefined'
    ) {
        return;
    }

    const maxAge =
        days * 24 * 60 * 60;

    document.cookie =
        `${name}=${encodeURIComponent(value)};` +
        `path=/;` +
        `max-age=${maxAge};` +
        `SameSite=Lax`;
};


/*
|--------------------------------------------------------------------------
| Sistema operativo
|--------------------------------------------------------------------------
*/

const mediaQuery = () => {

    if (
        typeof window === 'undefined'
    ) {
        return null;
    }

    return window.matchMedia(
        '(prefers-color-scheme: dark)',
    );
};


/*
|--------------------------------------------------------------------------
| Contraste para colores personalizados
|--------------------------------------------------------------------------
*/

const getContrastColor = (
    hex: string,
): string => {

    const cleanHex =
        hex.replace('#', '');

    if (
        cleanHex.length !== 6
    ) {
        return '#ffffff';
    }

    const r =
        parseInt(
            cleanHex.substring(0, 2),
            16,
        );

    const g =
        parseInt(
            cleanHex.substring(2, 4),
            16,
        );

    const b =
        parseInt(
            cleanHex.substring(4, 6),
            16,
        );

    const luminance =
        (
            0.299 * r +
            0.587 * g +
            0.114 * b
        ) / 255;

    return luminance > 0.6
        ? '#111827'
        : '#ffffff';
};


/*
|--------------------------------------------------------------------------
| Limpiar estilos personalizados
|--------------------------------------------------------------------------
*/

const clearCustomPaletteStyles =
    () => {

        if (
            typeof document ===
            'undefined'
        ) {
            return;
        }

        const root =
            document.documentElement;

        CUSTOM_PROPERTIES.forEach(
            (property) => {

                root.style.removeProperty(
                    property,
                );
            },
        );
    };


/*
|--------------------------------------------------------------------------
| Aplicar colores personalizados
|--------------------------------------------------------------------------
*/

const applyCustomPalette =
    () => {

        if (
            typeof document ===
            'undefined'
        ) {
            return;
        }

        const root =
            document.documentElement;

        const primaryForeground =
            getContrastColor(
                customPrimary.value,
            );

        const secondaryForeground =
            getContrastColor(
                customSecondary.value,
            );


        root.style.setProperty(
            '--primary',
            customPrimary.value,
        );

        root.style.setProperty(
            '--primary-foreground',
            primaryForeground,
        );

        root.style.setProperty(
            '--secondary',
            customSecondary.value,
        );

        root.style.setProperty(
            '--secondary-foreground',
            secondaryForeground,
        );

        root.style.setProperty(
            '--ring',
            customPrimary.value,
        );

        root.style.setProperty(
            '--sidebar-primary',
            customPrimary.value,
        );

        root.style.setProperty(
            '--sidebar-primary-foreground',
            primaryForeground,
        );

        root.style.setProperty(
            '--chart-1',
            customPrimary.value,
        );

        root.style.setProperty(
            '--chart-2',
            customSecondary.value,
        );
    };


/*
|--------------------------------------------------------------------------
| Aplicar claro / oscuro / sistema
|--------------------------------------------------------------------------
*/

export function updateTheme(
    value: Appearance,
) {

    if (
        typeof window === 'undefined'
    ) {
        return;
    }


    if (
        value === 'system'
    ) {

        const systemIsDark =
            mediaQuery()?.matches ?? false;

        document.documentElement
            .classList
            .toggle(
                'dark',
                systemIsDark,
            );

        return;
    }


    document.documentElement
        .classList
        .toggle(
            'dark',
            value === 'dark',
        );
}


/*
|--------------------------------------------------------------------------
| Aplicar paleta
|--------------------------------------------------------------------------
*/

export function applyPalette(
    value: Palette,
) {

    if (
        typeof document ===
        'undefined'
    ) {
        return;
    }

    const root =
        document.documentElement;

    root.dataset.palette =
        value;

    clearCustomPaletteStyles();


    if (
        value === 'custom'
    ) {
        applyCustomPalette();
    }
}


/*
|--------------------------------------------------------------------------
| Aplicar todas las preferencias
|--------------------------------------------------------------------------
*/

const applyPreferences =
    (
        preferences:
            ThemePreferences,
    ) => {

        appearance.value =
            preferences.appearance;

        palette.value =
            preferences.palette;

        customPrimary.value =
            preferences.customPrimary;

        customSecondary.value =
            preferences.customSecondary;


        updateTheme(
            preferences.appearance,
        );

        applyPalette(
            preferences.palette,
        );
    };


/*
|--------------------------------------------------------------------------
| Preferencias del visitante
|--------------------------------------------------------------------------
*/

const getGuestPreferences =
    (): ThemePreferences => {

        if (
            typeof window ===
            'undefined'
        ) {
            return {
                ...DEFAULT_PREFERENCES,
            };
        }


        return {

            appearance:
                (
                    localStorage.getItem(
                        'guestAppearance',
                    )
                    ??
                    localStorage.getItem(
                        'appearance',
                    )
                    ??
                    'system'
                ) as Appearance,


            palette:
                (
                    localStorage.getItem(
                        'guestPalette',
                    )
                    ??
                    localStorage.getItem(
                        'palette',
                    )
                    ??
                    'library'
                ) as Palette,


            customPrimary:
                localStorage.getItem(
                    'guestCustomPrimary',
                )
                ??
                localStorage.getItem(
                    'customPrimary',
                )
                ??
                '#2563eb',


            customSecondary:
                localStorage.getItem(
                    'guestCustomSecondary',
                )
                ??
                localStorage.getItem(
                    'customSecondary',
                )
                ??
                '#ec4899',
        };
    };


const storeGuestPreferences =
    (
        preferences:
            ThemePreferences,
    ) => {

        if (
            typeof window ===
            'undefined'
        ) {
            return;
        }


        localStorage.setItem(
            'guestAppearance',
            preferences.appearance,
        );

        localStorage.setItem(
            'guestPalette',
            preferences.palette,
        );

        localStorage.setItem(
            'guestCustomPrimary',
            preferences.customPrimary,
        );

        localStorage.setItem(
            'guestCustomSecondary',
            preferences.customSecondary,
        );


        setCookie(
            'appearance',
            preferences.appearance,
        );

        setCookie(
            'palette',
            preferences.palette,
        );

        setCookie(
            'customPrimary',
            preferences.customPrimary,
        );

        setCookie(
            'customSecondary',
            preferences.customSecondary,
        );
    };


/*
|--------------------------------------------------------------------------
| Inicialización antes de Vue
|--------------------------------------------------------------------------
*/

const handleSystemThemeChange =
    () => {

        if (
            appearance.value ===
            'system'
        ) {
            updateTheme('system');
        }
    };


export function initializeTheme() {

    if (
        typeof window === 'undefined'
    ) {
        return;
    }


    /*
     * Si Laravel ya aplicó una apariencia
     * perteneciente a un perfil, no la
     * reemplazamos con localStorage.
     */
    const source =
        document.documentElement
            .dataset.themeSource;


    if (
        source !== 'profile'
    ) {

        applyPreferences(
            getGuestPreferences(),
        );
    }


    mediaQuery()?.addEventListener(
        'change',
        handleSystemThemeChange,
    );
}


/*
|--------------------------------------------------------------------------
| Composable
|--------------------------------------------------------------------------
*/

export function useAppearance() {

    const page =
        usePage<any>();


    /*
    |--------------------------------------------------------------------------
    | Usuario actual
    |--------------------------------------------------------------------------
    */

    const currentUser =
        computed(
            () =>
                page.props.auth
                    ?.user ?? null,
        );


    const isAuthenticated =
        computed(
            () =>
                Boolean(
                    currentUser.value
                        ?.id,
                ),
        );


    /*
    |--------------------------------------------------------------------------
    | Obtener configuración del perfil
    |--------------------------------------------------------------------------
    */

    const getProfilePreferences =
        (): ThemePreferences => {

            const saved =
                currentUser.value
                    ?.theme_preferences;


            return {

                appearance:
                    saved?.appearance
                    ??
                    'system',

                palette:
                    saved?.palette
                    ??
                    'library',

                customPrimary:
                    saved?.customPrimary
                    ??
                    '#2563eb',

                customSecondary:
                    saved?.customSecondary
                    ??
                    '#ec4899',
            };
        };


    /*
    |--------------------------------------------------------------------------
    | Cargar origen correcto
    |--------------------------------------------------------------------------
    */

    const loadCurrentPreferences =
        () => {

            /*
             * Cuenta iniciada:
             * usar configuración de MySQL.
             */
            if (
                isAuthenticated.value
            ) {

                applyPreferences(
                    getProfilePreferences(),
                );

                return;
            }


            /*
             * Visitante:
             * usar configuración del navegador.
             */
            applyPreferences(
                getGuestPreferences(),
            );
        };


    /*
    |--------------------------------------------------------------------------
    | Al montar
    |--------------------------------------------------------------------------
    */

    onMounted(
        () => {
            loadCurrentPreferences();
        },
    );


    /*
    |--------------------------------------------------------------------------
    | Detectar cambio de cuenta
    |--------------------------------------------------------------------------
    |
    | Ejemplo:
    |
    | Admin -> logout -> Bibliotecario
    |
    */

    watch(
        () =>
            currentUser.value
                ?.id,

        () => {
            loadCurrentPreferences();
        },
    );


    /*
    |--------------------------------------------------------------------------
    | Detectar preferencias recibidas desde Laravel
    |--------------------------------------------------------------------------
    */

    watch(
        () =>
            JSON.stringify(
                currentUser.value
                    ?.theme_preferences
                    ?? null,
            ),

        () => {

            if (
                isAuthenticated.value
            ) {

                loadCurrentPreferences();
            }
        },
    );


    /*
    |--------------------------------------------------------------------------
    | Guardar automáticamente en el perfil
    |--------------------------------------------------------------------------
    */

    const saveProfilePreferences =
        (
            preferences:
                ThemePreferences,
        ) => {

            router.patch(
                '/settings/appearance/preferences',

            {
                appearance: preferences.appearance,
                palette: preferences.palette,
                customPrimary: preferences.customPrimary,
                customSecondary: preferences.customSecondary,
            },

    {
                    preserveScroll: true,
                    preserveState: true,

                    onSuccess: () => {

                        console.log(
                            'Preferencias guardadas en el perfil:',
                            preferences,
                        );
                    },

                    onError: (
                        errors,
                    ) => {

                        console.error(
                            'Error al guardar preferencias:',
                            errors,
                        );
                    },
                },
            );
        };


    /*
    |--------------------------------------------------------------------------
    | Decidir dónde guardar
    |--------------------------------------------------------------------------
    */

    const persist =
        () => {

            const preferences:
                ThemePreferences = {

                appearance:
                    appearance.value,

                palette:
                    palette.value,

                customPrimary:
                    customPrimary.value,

                customSecondary:
                    customSecondary.value,
            };


            /*
             * Usuario autenticado:
             * guardar en MySQL.
             */
            if (
                isAuthenticated.value
            ) {

                saveProfilePreferences(
                    preferences,
                );

                return;
            }


            /*
             * Visitante:
             * guardar localmente.
             */
            storeGuestPreferences(
                preferences,
            );
        };


    /*
    |--------------------------------------------------------------------------
    | Cambiar modo
    |--------------------------------------------------------------------------
    */

    function updateAppearance(
        value: Appearance,
    ) {

        appearance.value =
            value;

        updateTheme(value);

        persist();
    }


    /*
    |--------------------------------------------------------------------------
    | Cambiar paleta
    |--------------------------------------------------------------------------
    */

    function updatePalette(
        value: Palette,
    ) {

        palette.value =
            value;

        applyPalette(value);

        persist();
    }


    /*
    |--------------------------------------------------------------------------
    | Colores personalizados
    |--------------------------------------------------------------------------
    */

    function updateCustomColors(
        primary: string,
        secondary: string,
    ) {

        customPrimary.value =
            primary;

        customSecondary.value =
            secondary;

        palette.value =
            'custom';


        applyPalette(
            'custom',
        );

        persist();
    }


    /*
    |--------------------------------------------------------------------------
    | Restablecer
    |--------------------------------------------------------------------------
    */

    function resetThemePreferences() {

        appearance.value =
            'system';

        palette.value =
            'library';

        customPrimary.value =
            '#2563eb';

        customSecondary.value =
            '#ec4899';


        updateTheme(
            'system',
        );

        applyPalette(
            'library',
        );

        persist();
    }


    return {
        appearance,
        palette,

        customPrimary,
        customSecondary,

        isAuthenticated,

        updateAppearance,
        updatePalette,
        updateCustomColors,
        resetThemePreferences,
    };
}