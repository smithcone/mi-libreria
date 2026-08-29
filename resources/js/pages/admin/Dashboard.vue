<!-- resources/js/pages/admin/Dashboard.vue -->
<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookMarked,
    BookOpen,
    Clock,
    Download,
    FileText,
    Library,
    Plus,
    Shield,
    TrendingUp,
    UserPlus,
    Users,
    Zap,
    X, // Importamos la X para cerrar el Drawer
} from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import VueApexCharts from 'vue3-apexcharts'; // Importamos la librería de gráficos

defineProps<{
    stats: {
        total_books: number;
        total_users: number;
        total_downloads: number;
        active_loans: number;
        pending_reservations: number;
        trends: {
            books: number;
            users: number;
            downloads: number;
        };
        recent_activity: Array<{
            type: string;
            title: string;
            description: string;
            time: string;
            time_ago: string;
        }>;
        library_overview: {
            digital: number;
            physical: number;
        };
        performance_metrics: {
            system_usage: number;
        };
    };
    userRole: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard Administración',
        href: dashboard().url,
    },
];

// Estado para animaciones iniciales
const isVisible = ref(false);

// ===============================================
// 1. CONFIGURACIÓN DEL GRÁFICO (APEXCHARTS)
// ===============================================
const chartSeries = ref([
    {
        name: 'Préstamos',
        data: [12, 19, 15, 25, 18, 30, 22] // Puedes conectar esto a tu backend luego
    },
    {
        name: 'Devoluciones',
        data: [8, 15, 12, 18, 20, 15, 28]
    }
]);

const chartOptions = ref({
    chart: {
        type: 'area',
        height: 320,
        toolbar: { show: false },
        background: 'transparent',
        fontFamily: 'Inter, sans-serif',
    },
    colors: ['#8b5cf6', '#10b981'], // Morado y Verde
    stroke: { curve: 'smooth', width: 2 },
    theme: { mode: 'dark' },
    xaxis: {
        categories: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
        labels: { style: { colors: '#94a3b8' } },
        axisBorder: { show: false },
        axisTicks: { show: false }
    },
    yaxis: {
        labels: { style: { colors: '#94a3b8' } }
    },
    grid: {
        borderColor: '#1e293b',
        strokeDashArray: 4,
    },
    dataLabels: { enabled: false },
    tooltip: { theme: 'dark' },
    legend: { position: 'top', horizontalAlign: 'right' }
});

// ===============================================
// 2. LÓGICA DEL PANEL LATERAL (DRAWER)
// ===============================================
const isDrawerOpen = ref(false);
const selectedActivity = ref<any>(null);

const openDrawer = (activity: any) => {
    selectedActivity.value = activity;
    isDrawerOpen.value = true;
};

const closeDrawer = () => {
    isDrawerOpen.value = false;
    // Limpiamos los datos después de que termine la animación
    setTimeout(() => {
        selectedActivity.value = null;
    }, 300);
};

onMounted(() => {
    setTimeout(() => {
        isVisible.value = true;
    }, 100);
});
</script>

<template>

    <Head title="Dashboard Administración" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-4 sm:p-6">
            <!-- Header -->
            <div class="animate-slide-up mb-8" :class="{ 'animate-in': isVisible }">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-foreground">
                            Dashboard de Administración
                        </h1>
                        <p class="mt-2 flex items-center gap-2 text-muted-foreground">
                            <Shield class="h-4 w-4 text-primary" />
                            Bienvenido al panel de control de la biblioteca
                            <span class="font-semibold text-primary capitalize">({{ userRole }})</span>
                        </p>
                    </div>
                    <div
                        class="flex shrink-0 items-center gap-2 rounded-lg border border-primary/20 bg-primary/10 px-4 py-2 text-primary">
                        <Zap class="h-4 w-4 animate-pulse" />
                        <span class="text-sm font-medium">Sistema Activo</span>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="mb-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Total Libros -->
                <div class="group animate-slide-up overflow-hidden rounded-xl border border-border bg-card shadow-lg transition-all duration-500 hover:-translate-y-1 hover:border-primary/30 hover:shadow-xl"
                    :class="{ 'animate-in': isVisible }" style="animation-delay: 0.1s">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="mb-2 text-sm font-medium text-muted-foreground">Total Libros</p>
                                <p class="text-3xl font-bold text-foreground">{{ stats.total_books }}</p>
                                <div class="mt-2 flex items-center gap-1 text-xs" :class="stats.trends.books >= 0 ? 'text-success' : 'text-destructive'">
                                    <TrendingUp class="h-3 w-3" :class="{ 'rotate-180': stats.trends.books < 0 }" />
                                    <span>{{ stats.trends.books > 0 ? '+' : '' }}{{ stats.trends.books }}% este mes</span>
                                </div>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 transition-transform duration-300 group-hover:scale-110">
                                <BookOpen class="h-6 w-6 text-primary" />
                            </div>
                        </div>
                    </div>
                    <div class="h-1 w-0 bg-gradient-to-r from-primary to-primary/60 transition-all duration-500 group-hover:w-full"></div>
                </div>

                <!-- Total Usuarios -->
                <div class="group animate-slide-up overflow-hidden rounded-xl border border-border bg-card shadow-lg transition-all duration-500 hover:-translate-y-1 hover:border-secondary/30 hover:shadow-xl"
                    :class="{ 'animate-in': isVisible }" style="animation-delay: 0.2s">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="mb-2 text-sm font-medium text-muted-foreground">Total Usuarios</p>
                                <p class="text-3xl font-bold text-foreground">{{ stats.total_users }}</p>
                                <div class="mt-2 flex items-center gap-1 text-xs" :class="stats.trends.users >= 0 ? 'text-success' : 'text-destructive'">
                                    <TrendingUp class="h-3 w-3" :class="{ 'rotate-180': stats.trends.users < 0 }" />
                                    <span>{{ stats.trends.users > 0 ? '+' : '' }}{{ stats.trends.users }}% este mes</span>
                                </div>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-secondary/10 transition-transform duration-300 group-hover:scale-110">
                                <Users class="h-6 w-6 text-secondary" />
                            </div>
                        </div>
                    </div>
                    <div class="h-1 w-0 bg-gradient-to-r from-secondary to-secondary/60 transition-all duration-500 group-hover:w-full"></div>
                </div>

                <!-- Total Descargas -->
                <div class="group animate-slide-up overflow-hidden rounded-xl border border-border bg-card shadow-lg transition-all duration-500 hover:-translate-y-1 hover:border-primary/30 hover:shadow-xl"
                    :class="{ 'animate-in': isVisible }" style="animation-delay: 0.3s">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="mb-2 text-sm font-medium text-muted-foreground">Total Descargas</p>
                                <p class="text-3xl font-bold text-foreground">{{ stats.total_downloads }}</p>
                                <div class="mt-2 flex items-center gap-1 text-xs" :class="stats.trends.downloads >= 0 ? 'text-success' : 'text-destructive'">
                                    <TrendingUp class="h-3 w-3" :class="{ 'rotate-180': stats.trends.downloads < 0 }" />
                                    <span>{{ stats.trends.downloads > 0 ? '+' : '' }}{{ stats.trends.downloads }}% este mes</span>
                                </div>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 transition-transform duration-300 group-hover:scale-110">
                                <Download class="h-6 w-6 text-primary" />
                            </div>
                        </div>
                    </div>
                    <div class="h-1 w-0 bg-gradient-to-r from-primary to-primary/60 transition-all duration-500 group-hover:w-full"></div>
                </div>

                <!-- Préstamos Activos -->
                <div class="group animate-slide-up overflow-hidden rounded-xl border border-border bg-card shadow-lg transition-all duration-500 hover:-translate-y-1 hover:border-secondary/30 hover:shadow-xl"
                    :class="{ 'animate-in': isVisible }" style="animation-delay: 0.4s">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="mb-2 text-sm font-medium text-muted-foreground">Préstamos Activos</p>
                                <p class="text-3xl font-bold text-foreground">{{ stats.active_loans }}</p>
                                <div class="mt-2 flex items-center gap-1 text-xs text-muted-foreground">
                                    <Clock class="h-3 w-3" />
                                    <span>{{ stats.pending_reservations }} reservas pendientes</span>
                                </div>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-secondary/10 transition-transform duration-300 group-hover:scale-110">
                                <BookMarked class="h-6 w-6 text-secondary" />
                            </div>
                        </div>
                    </div>
                    <div class="h-1 w-0 bg-gradient-to-r from-secondary to-secondary/60 transition-all duration-500 group-hover:w-full"></div>
                </div>
            </div>

            <!-- GRÁFICO MODERNO -->
            <div class="mb-8 rounded-xl border border-border bg-card p-6 shadow-sm animate-slide-up" :class="{ 'animate-in': isVisible }" style="animation-delay: 0.5s">
                <h3 class="mb-4 text-lg font-semibold text-foreground">Flujo de Movimientos (Últimos 7 días)</h3>
                <div class="w-full overflow-hidden">
                    <VueApexCharts type="area" height="320" :options="chartOptions" :series="chartSeries" />
                </div>
            </div>

            <!-- Quick Actions & Recent Activity -->
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <!-- Acciones Rápidas -->
                <div class="lg:col-span-2">
                    <div class="animate-slide-up rounded-xl border border-border bg-card p-6 shadow-lg"
                        :class="{ 'animate-in': isVisible }" style="animation-delay: 0.6s">
                        <div class="mb-6 flex items-center justify-between">
                            <h2 class="text-xl font-bold text-foreground">Acciones Rápidas</h2>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <a href="/admin/books" class="group relative overflow-hidden rounded-xl border border-border bg-background p-6 transition-all duration-300 hover:-translate-y-1 hover:border-primary/50 hover:shadow-md">
                                <div class="relative z-10 flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 transition-transform duration-300 group-hover:scale-110">
                                            <Plus class="h-6 w-6 text-primary" />
                                        </div>
                                        <div>
                                            <h3 class="font-semibold text-foreground transition-colors duration-300 group-hover:text-primary">Gestionar Libros</h3>
                                            <p class="text-sm text-muted-foreground">Agregar, editar o eliminar</p>
                                        </div>
                                    </div>
                                    <ArrowRight class="h-5 w-5 text-muted-foreground transition-all duration-300 group-hover:translate-x-1 group-hover:text-primary" />
                                </div>
                            </a>
                            <a href="/admin/users" class="group relative overflow-hidden rounded-xl border border-border bg-background p-6 transition-all duration-300 hover:-translate-y-1 hover:border-secondary/50 hover:shadow-md">
                                <div class="relative z-10 flex items-center justify-between">
                                    <div class="flex items-center gap-4">
                                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-secondary/10 transition-transform duration-300 group-hover:scale-110">
                                            <UserPlus class="h-6 w-6 text-secondary" />
                                        </div>
                                        <div>
                                            <h3 class="font-semibold text-foreground transition-colors duration-300 group-hover:text-secondary">Gestionar Usuarios</h3>
                                            <p class="text-sm text-muted-foreground">Administrar cuentas</p>
                                        </div>
                                    </div>
                                    <ArrowRight class="h-5 w-5 text-muted-foreground transition-all duration-300 group-hover:translate-x-1 group-hover:text-secondary" />
                                </div>
                            </a>
                            <!-- Puedes agregar más acciones aquí -->
                        </div>
                    </div>
                </div>

                <!-- Actividad Reciente (AHORA ABRE EL DRAWER) -->
                <div class="space-y-8">
                    <div class="animate-slide-up rounded-xl border border-border bg-card p-6 shadow-lg"
                        :class="{ 'animate-in': isVisible }" style="animation-delay: 0.7s">
                        <h3 class="mb-4 text-lg font-semibold text-foreground">Actividad Reciente</h3>
                        <div class="space-y-3">
                            <button v-for="(activity, index) in stats.recent_activity" :key="index" @click="openDrawer(activity)"
                                class="w-full text-left flex items-center gap-3 rounded-lg p-2 transition-colors duration-200 hover:bg-accent/50 focus:outline-none focus:ring-2 focus:ring-primary/50 cursor-pointer">
                                
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg" :class="{
                                    'bg-primary/10': activity.type === 'download' || activity.type === 'book_added',
                                    'bg-secondary/10': activity.type === 'user_registered'
                                }">
                                    <Download v-if="activity.type === 'download'" class="h-4 w-4 text-primary" />
                                    <BookOpen v-else-if="activity.type === 'book_added'" class="h-4 w-4 text-primary" />
                                    <Users v-else-if="activity.type === 'user_registered'" class="h-4 w-4 text-secondary" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-foreground">{{ activity.title }}</p>
                                    <p class="text-xs text-muted-foreground">{{ activity.description }} • {{ activity.time_ago }}</p>
                                </div>
                            </button>
                            
                            <div v-if="stats.recent_activity.length === 0" class="text-center text-sm text-muted-foreground py-4">
                                No hay actividad reciente.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- =============================================== -->
        <!-- PANEL LATERAL (DRAWER) -->
        <!-- =============================================== -->
        <div v-if="isDrawerOpen" class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
            <!-- Fondo oscuro difuminado -->
            <div class="absolute inset-0 bg-background/80 backdrop-blur-sm transition-opacity" @click="closeDrawer"></div>
            
            <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
                <!-- Panel deslizable -->
                <div class="w-full max-w-full transform transition-transform duration-500 ease-in-out bg-card shadow-2xl border-l border-border sm:max-w-md" 
                     :class="isDrawerOpen ? 'translate-x-0' : 'translate-x-full'">
                    
                    <div class="flex h-full flex-col overflow-y-scroll py-6 px-4 sm:px-6">
                        <!-- Cabecera del Panel -->
                        <div class="flex items-start justify-between border-b border-border pb-4">
                            <h2 class="text-xl font-bold text-foreground">Detalle de Actividad</h2>
                            <button @click="closeDrawer" class="rounded-md text-muted-foreground hover:bg-muted/50 hover:text-foreground p-1 transition-colors">
                                <X class="h-6 w-6" />
                            </button>
                        </div>
                        
                        <!-- Contenido Dinámico del Panel -->
                        <div class="relative mt-6 flex-1" v-if="selectedActivity">
                            <div class="space-y-6">
                                <div>
                                    <span class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-medium text-primary">
                                        {{ selectedActivity.type.replace('_', ' ').toUpperCase() }}
                                    </span>
                                </div>
                                <div>
                                    <h3 class="text-2xl font-bold text-foreground">{{ selectedActivity.title }}</h3>
                                    <p class="mt-2 text-base text-muted-foreground">{{ selectedActivity.description }}</p>
                                </div>
                                <div class="rounded-xl border border-border bg-muted/20 p-4">
                                    <div class="flex items-center gap-2 text-sm text-muted-foreground">
                                        <Clock class="h-4 w-4" />
                                        <span>Registrado el {{ selectedActivity.time }} ({{ selectedActivity.time_ago }})</span>
                                    </div>
                                </div>
                                
                                <!-- Botones de acción dentro del Drawer -->
                                <div class="pt-4 border-t border-border">
                                    <button @click="closeDrawer" class="w-full rounded-lg bg-primary px-4 py-2 font-medium text-primary-foreground transition-colors hover:bg-primary/90">
                                        Marcar como revisado
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.animate-slide-up {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.6s ease-out;
}

.animate-slide-up.animate-in {
    opacity: 1;
    transform: translateY(0);
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in-up {
    animation: fadeInUp 0.6s ease-out forwards;
}
</style>