<script setup lang="ts">
import {
    paletteOptions,
    type Appearance,
    type Palette,
    useAppearance,
} from '@/composables/useAppearance';

import {
    Check,
    Monitor,
    Moon,
    Palette as PaletteIcon,
    RotateCcw,
    Sun,
    UserRound,
    X,
} from 'lucide-vue-next';

import {
    ref,
} from 'vue';


const open =
    ref(false);


const {
    appearance,
    palette,

    customPrimary,
    customSecondary,

    isAuthenticated,

    updateAppearance,
    updatePalette,
    updateCustomColors,
    resetThemePreferences,
} = useAppearance();


const appearanceOptions: {
    value: Appearance;
    label: string;
    icon: typeof Sun;
}[] = [

    {
        value: 'light',
        label: 'Claro',
        icon: Sun,
    },

    {
        value: 'dark',
        label: 'Oscuro',
        icon: Moon,
    },

    {
        value: 'system',
        label: 'Sistema',
        icon: Monitor,
    },
];


const selectPalette =
    (
        value: Palette,
    ) => {

        updatePalette(value);
    };


const onPrimaryChange = (event: Event) => {
    const target = event.target as HTMLInputElement;

    updateCustomColors(
        target.value,
        customSecondary.value,
    );
};

const onSecondaryChange = (event: Event) => {
    const target = event.target as HTMLInputElement;

    updateCustomColors(
        customPrimary.value,
        target.value,
    );
};


const getPaletteColors =
    (
        option:
            (typeof paletteOptions)[number],
    ) => {

        if (
            option.value ===
            'custom'
        ) {

            return [
                customPrimary.value,
                customSecondary.value,
            ];
        }

        return option.colors;
    };
</script>


<template>

    <!-- BOTÓN FLOTANTE -->

    <button
        type="button"
        class="
            fixed
            bottom-5
            right-5
            z-[100]
            flex
            h-12
            w-12
            items-center
            justify-center
            rounded-full
            border
            border-border
            bg-card
            text-card-foreground
            shadow-lg
            transition
            hover:scale-105
            hover:bg-accent
        "
        title="Personalizar apariencia"
        aria-label="Personalizar apariencia"
        @click="open = true"
    >

        <PaletteIcon
            class="h-5 w-5"
        />

    </button>


    <Transition name="theme-fade">

        <div
            v-if="open"
            class="
                fixed
                inset-0
                z-[110]
                bg-black/30
                backdrop-blur-[2px]
            "
            @click.self="
                open = false
            "
        >

            <div
                class="
                    absolute
                    bottom-4
                    right-4
                    max-h-[90vh]
                    w-[calc(100%-2rem)]
                    max-w-md
                    overflow-y-auto
                    rounded-2xl
                    border
                    border-border
                    bg-card
                    p-5
                    text-card-foreground
                    shadow-2xl

                    sm:bottom-6
                    sm:right-6
                "
            >

                <!-- CABECERA -->

                <div
                    class="
                        mb-5
                        flex
                        items-start
                        justify-between
                        gap-4
                    "
                >

                    <div>

                        <h2
                            class="
                                text-lg
                                font-semibold
                            "
                        >
                            Personalizar apariencia
                        </h2>


                        <p
                            class="
                                mt-1
                                text-sm
                                text-muted-foreground
                            "
                        >

                            Elige cómo quieres ver
                            MIS Library.

                        </p>

                    </div>


                    <button
                        type="button"
                        class="
                            rounded-lg
                            p-2
                            text-muted-foreground
                            transition
                            hover:bg-accent
                            hover:text-foreground
                        "
                        aria-label="Cerrar"
                        @click="
                            open = false
                        "
                    >

                        <X
                            class="h-5 w-5"
                        />

                    </button>

                </div>


                <!-- INDICADOR DE GUARDADO -->

                <div
                    class="
                        mb-5
                        flex
                        items-center
                        gap-2
                        rounded-lg
                        border
                        border-border
                        bg-background
                        px-3
                        py-2
                        text-xs
                        text-muted-foreground
                    "
                >

                    <UserRound
                        class="h-4 w-4"
                    />


                    <span v-if="isAuthenticated">

                        Los cambios se guardan
                        automáticamente en tu perfil.

                    </span>


                    <span v-else>

                        Los cambios se guardan
                        en este navegador.

                    </span>

                </div>


                <!-- MODO -->

                <section>

                    <p
                        class="
                            mb-3
                            text-sm
                            font-semibold
                        "
                    >
                        Modo
                    </p>


                    <div
                        class="
                            grid
                            grid-cols-3
                            gap-2
                        "
                    >

                        <button
                            v-for="
                                option
                                in appearanceOptions
                            "
                            :key="
                                option.value
                            "
                            type="button"
                            class="
                                flex
                                flex-col
                                items-center
                                justify-center
                                gap-1.5
                                rounded-xl
                                border
                                px-3
                                py-3
                                text-sm
                                transition
                            "
                            :class="
                                appearance ===
                                option.value

                                    ? 'border-primary bg-primary/10 text-primary'

                                    : 'border-border bg-background hover:bg-accent'
                            "
                            @click="
                                updateAppearance(
                                    option.value,
                                )
                            "
                        >

                            <component
                                :is="
                                    option.icon
                                "
                                class="h-5 w-5"
                            />


                            <span>
                                {{
                                    option.label
                                }}
                            </span>

                        </button>

                    </div>

                </section>


                <div
                    class="
                        my-5
                        border-t
                        border-border
                    "
                />


                <!-- PALETAS -->

                <section>

                    <div class="mb-3">

                        <p
                            class="
                                text-sm
                                font-semibold
                            "
                        >
                            Paleta de colores
                        </p>


                        <p
                            class="
                                mt-1
                                text-xs
                                text-muted-foreground
                            "
                        >
                            Funciona tanto en
                            modo claro como oscuro.
                        </p>

                    </div>


                    <div
                        class="
                            grid
                            grid-cols-2
                            gap-2
                        "
                    >

                        <button
                            v-for="
                                option
                                in paletteOptions
                            "
                            :key="
                                option.value
                            "
                            type="button"
                            class="
                                relative
                                rounded-xl
                                border
                                p-3
                                text-left
                                transition
                            "
                            :class="
                                palette ===
                                option.value

                                    ? 'border-primary bg-primary/5 ring-1 ring-primary'

                                    : 'border-border bg-background hover:bg-accent'
                            "
                            @click="
                                selectPalette(
                                    option.value,
                                )
                            "
                        >

                            <Check
                                v-if="
                                    palette ===
                                    option.value
                                "
                                class="
                                    absolute
                                    right-2
                                    top-2
                                    h-4
                                    w-4
                                    text-primary
                                "
                            />


                            <div
                                class="
                                    mb-2
                                    flex
                                    gap-1.5
                                "
                            >

                                <span
                                    v-for="
                                        color
                                        in getPaletteColors(
                                            option,
                                        )
                                    "
                                    :key="color"
                                    class="
                                        h-5
                                        w-5
                                        rounded-full
                                        border
                                        border-black/10
                                    "
                                    :style="{
                                        backgroundColor:
                                            color,
                                    }"
                                />

                            </div>


                            <p
                                class="
                                    pr-4
                                    text-sm
                                    font-medium
                                "
                            >
                                {{
                                    option.label
                                }}
                            </p>


                            <p
                                class="
                                    mt-0.5
                                    text-[11px]
                                    leading-4
                                    text-muted-foreground
                                "
                            >
                                {{
                                    option.description
                                }}
                            </p>

                        </button>

                    </div>

                </section>


                <!-- PERSONALIZADA -->

                <section
                    v-if="
                        palette === 'custom'
                    "
                    class="
                        mt-4
                        rounded-xl
                        border
                        border-border
                        bg-background
                        p-4
                    "
                >

                    <p
                        class="
                            mb-3
                            text-sm
                            font-semibold
                        "
                    >
                        Tus colores
                    </p>


                    <div
                        class="
                            grid
                            gap-3
                            sm:grid-cols-2
                        "
                    >

                        <label
                            class="
                                flex
                                items-center
                                justify-between
                                gap-3
                                rounded-lg
                                border
                                border-border
                                p-3
                            "
                        >

                            <div>

                                <p
                                    class="
                                        text-xs
                                        font-medium
                                    "
                                >
                                    Principal
                                </p>

                                <p
                                    class="
                                        text-[11px]
                                        text-muted-foreground
                                    "
                                >
                                    {{
                                        customPrimary
                                    }}
                                </p>

                            </div>


                            <input
                                type="color"
                                :value="
                                    customPrimary
                                "
                                class="
                                    h-9
                                    w-11
                                    cursor-pointer
                                    rounded
                                    border-0
                                    bg-transparent
                                    p-0
                                "
                                @change="
                                    onPrimaryChange
                                "
                            />

                        </label>


                        <label
                            class="
                                flex
                                items-center
                                justify-between
                                gap-3
                                rounded-lg
                                border
                                border-border
                                p-3
                            "
                        >

                            <div>

                                <p
                                    class="
                                        text-xs
                                        font-medium
                                    "
                                >
                                    Secundario
                                </p>

                                <p
                                    class="
                                        text-[11px]
                                        text-muted-foreground
                                    "
                                >
                                    {{
                                        customSecondary
                                    }}
                                </p>

                            </div>


                            <input
                                type="color"
                                :value="
                                    customSecondary
                                "
                                class="
                                    h-9
                                    w-11
                                    cursor-pointer
                                    rounded
                                    border-0
                                    bg-transparent
                                    p-0
                                "
                                @change="
                                    onSecondaryChange
                                "
                            />

                        </label>

                    </div>

                </section>


                <!-- RESTABLECER -->

                <button
                    type="button"
                    class="
                        mt-5
                        flex
                        w-full
                        items-center
                        justify-center
                        gap-2
                        rounded-xl
                        border
                        border-border
                        px-4
                        py-2.5
                        text-sm
                        font-medium
                        transition
                        hover:bg-accent
                    "
                    @click="
                        resetThemePreferences()
                    "
                >

                    <RotateCcw
                        class="h-4 w-4"
                    />

                    Restablecer apariencia

                </button>


                <p
                    class="
                        mt-3
                        text-center
                        text-[11px]
                        text-muted-foreground
                    "
                >

                    <template
                        v-if="
                            isAuthenticated
                        "
                    >
                        Esta preferencia pertenece
                        únicamente a tu cuenta.
                    </template>


                    <template v-else>
                        Esta preferencia pertenece
                        únicamente a este navegador.
                    </template>

                </p>

            </div>

        </div>

    </Transition>

</template>


<style scoped>

.theme-fade-enter-active,
.theme-fade-leave-active {
    transition:
        opacity 0.2s ease;
}


.theme-fade-enter-from,
.theme-fade-leave-to {
    opacity: 0;
}

</style>