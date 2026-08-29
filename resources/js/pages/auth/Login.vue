<!-- resources/js/pages/auth/Login.vue -->
<script setup lang="ts">
import { ref, onUnmounted } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { register } from '@/routes';
import { BookOpen, Check, LoaderCircle, Plus, ArrowLeft } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canRegister: boolean;
}>();

const step = ref(1);
const countdown = ref(0);
let timerInterval: ReturnType<typeof setInterval> | null = null;

const form = useForm({
    email: '',
    code: '',
});

// Lógica del temporizador de 60 segundos
const startTimer = () => {
    countdown.value = 60;
    if (timerInterval) clearInterval(timerInterval);
    
    timerInterval = setInterval(() => {
        if (countdown.value > 0) {
            countdown.value--;
        } else {
            if (timerInterval) clearInterval(timerInterval);
        }
    }, 1000);
};

const requestOtp = () => {
    form.post('/login/request-otp', {
        preserveScroll: true,
        onSuccess: () => {
            step.value = 2;
            startTimer();
        },
    });
};

const verifyOtp = () => {
    form.post('/login/verify-otp', {
        preserveScroll: true,
    });
};

const goBack = () => {
    step.value = 1;
    form.code = '';
    form.clearErrors();
    if (timerInterval) clearInterval(timerInterval);
};

// Limpiar el temporizador si el componente se destruye
onUnmounted(() => {
    if (timerInterval) clearInterval(timerInterval);
});
</script>

<template>
    <Head title="Iniciar sesión" />

    <div class="grid min-h-screen lg:grid-cols-2">
        <!-- Lado izquierdo: Hero Section -->
        <div class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-12 text-white lg:flex">
            <div class="absolute inset-0 bg-[url('https://images.unsplash.com/photo-1521587760476-6c12a4b040da?q=80&w=2070')] bg-cover bg-center opacity-20"></div>

            <div class="relative z-10">
                <div class="mb-8 flex items-center gap-2">
                    <img src="/images/logos/transparente-white.png" alt="Logo" class="h-20 w-auto" />
                </div>

                <div class="max-w-md">
                    <h1 class="mb-6 text-4xl leading-tight font-bold">
                        Descubre mundos infinitos a través de la lectura
                    </h1>
                    <p class="mb-8 text-lg text-slate-300">
                        Accede a miles de libros, artículos y recursos digitales desde cualquier lugar.
                    </p>
                </div>
            </div>

            <div class="relative z-10 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="mt-1 rounded-full bg-white/10 p-1">
                        <Check class="h-4 w-4" />
                    </div>
                    <div>
                        <h3 class="mb-1 font-semibold">Colección ilimitada</h3>
                        <p class="text-sm text-slate-300">Miles de títulos disponibles 24/7</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <div class="mt-1 rounded-full bg-white/10 p-1">
                        <Plus class="h-4 w-4" />
                    </div>
                    <div>
                        <h3 class="mb-1 font-semibold">Acceso multiplataforma</h3>
                        <p class="text-sm text-slate-300">Lee desde tu dispositivo favorito</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lado derecho: Formulario Dinámico (OTP) -->
        <div class="flex items-center justify-center bg-background p-4 sm:p-8">
            <div class="w-full max-w-md">
                <!-- Logo móvil -->
                <div class="mb-6 sm:mb-8 flex items-center justify-center gap-2 lg:hidden">
                    <img src="/images/logos/transparente-dark.png" alt="Logo" class="block h-16 sm:h-20 w-auto dark:hidden" />
                    <img src="/images/logos/transparente-white.png" alt="Logo" class="hidden h-16 sm:h-20 w-auto dark:block" />
                </div>

                <div class="mb-6 sm:mb-8">
                    <h2 class="mb-2 text-2xl sm:text-3xl font-bold text-foreground">
                        Iniciar sesión
                    </h2>
                    <p class="text-muted-foreground text-sm sm:text-base" v-if="step === 1">
                        Ingresa tu correo institucional para recibir tu código de acceso.
                    </p>
                    <p class="text-muted-foreground text-sm sm:text-base" v-else>
                        Hemos enviado un código de 6 dígitos a <span class="font-bold text-foreground">{{ form.email }}</span>
                    </p>
                </div>

                <div v-if="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">
                    {{ status }}
                </div>

                <!-- PASO 1: Ingresar Correo -->
                <form v-if="step === 1" @submit.prevent="requestOtp" class="space-y-6">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Label for="email" class="font-medium text-foreground">Correo electrónico</Label>
                            <Input id="email" type="email" v-model="form.email" required autofocus :tabindex="1"
                                autocomplete="email" placeholder="tu@institucion.edu" class="h-11" />
                            <InputError :message="form.errors.email" />
                        </div>

                        <Button type="submit" class="h-11 w-full bg-primary font-medium text-primary-foreground hover:bg-primary/90"
                            :tabindex="2" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Enviar código de acceso
                        </Button>
                    </div>
                </form>

                <!-- PASO 2: Ingresar Código OTP (con Temporizador) -->
                <form v-if="step === 2" @submit.prevent="verifyOtp" class="space-y-6">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Label for="code" class="font-medium text-foreground">Código de seguridad</Label>
                            <Input id="code" type="text" v-model="form.code" required autofocus :tabindex="1"
                                placeholder="A1B2C3" class="h-11 text-center text-2xl tracking-widest uppercase" maxlength="6" />
                            <InputError :message="form.errors.code" />
                        </div>

                        <Button type="submit" class="h-11 w-full bg-primary font-medium text-primary-foreground hover:bg-primary/90"
                            :tabindex="2" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            Verificar e Iniciar Sesión
                        </Button>

                        <!-- SECCIÓN DE REENVÍO Y RETORNO -->
                        <div class="flex flex-col items-center justify-center space-y-3 pt-2">
                            <div class="text-sm">
                                <span v-if="countdown > 0" class="text-muted-foreground">
                                    Podrás solicitar otro código en <span class="font-bold">{{ countdown }}s</span>
                                </span>
                                <button v-else type="button" @click="requestOtp" :disabled="form.processing" 
                                    class="font-medium text-primary hover:underline disabled:opacity-50">
                                    Reenviar código
                                </button>
                            </div>

                            <button type="button" @click="goBack" class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground">
                                <ArrowLeft class="mr-1 h-4 w-4" />
                                Usar otro correo
                            </button>
                        </div>
                    </div>
                </form>

                <div class="pt-6 text-center text-sm text-muted-foreground" v-if="canRegister && step === 1">
                    ¿No tienes una cuenta?
                    <TextLink :href="register()" :tabindex="3" class="font-medium text-primary hover:text-primary/80">
                        Crear cuenta
                    </TextLink>
                </div>
            </div>
        </div>
    </div>
</template>