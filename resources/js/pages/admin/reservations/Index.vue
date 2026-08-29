<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Ban,
    Calendar,
    CheckCircle,
    Clock,
    Filter,
    Package,
    RefreshCw,
    Search,
    User,
    XCircle,
    LayoutGrid,
    List,
    GripVertical
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Book {
    id: number;
    title: string;
    cover_image: string | null;
    cover_url?: string | null;
}

interface PhysicalCopy {
    id: number;
    copy_number: string;
    status: string;
    book: Book;
}

interface ReservationUser {
    id: number;
    name: string;
    last_name: string;
    email: string;
    dni: string;
}

interface Reservation {
    id: number;
    user_id: number;
    physical_copy_id: number | null;
    book_id: number | null;
    reservation_date: string;
    expiration_date: string;
    pickup_date: string | null;
    cancellation_date: string | null;
    status: 'pending' | 'ready' | 'collected' | 'expired' | 'cancelled';
    user: ReservationUser;
    physical_copy?: PhysicalCopy;
    book?: Book;
    queue_position?: number;
    total_in_queue?: number;
}

interface PaginatedReservations {
    data: Reservation[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
}

interface Stats {
    total: number;
    pending: number;
    ready: number;
    collected: number;
    expired: number;
    cancelled: number;
}

interface Props {
    reservations: PaginatedReservations;
    stats: Stats;
    filters: {
        status: string | null;
        search: string | null;
    };
}

const props = defineProps<Props>();

const breadcrumbs = [
    { title: 'Admin', href: '/admin/dashboard' },
    { title: 'Reservas', href: '/admin/reservations' },
];

const searchQuery = ref(props.filters.search || '');
const selectedStatus = ref(props.filters.status || '');
const processingId = ref<number | null>(null);

// NUEVO: Control de vista (Tabla vs Kanban)
const viewMode = ref<'table' | 'kanban'>('kanban');

// ===============================================
// COMPUTED
// ===============================================

const hasFilters = computed(() => {
    return props.filters.status || props.filters.search;
});

// NUEVO: Columnas para el Kanban
const kanbanColumns = computed(() => [
    {
        id: 'pending',
        title: 'En Cola (Lista de Espera)',
        borderColor: 'border-t-yellow-500',
        bgColor: 'bg-yellow-50/50 dark:bg-yellow-900/10',
        reservations: props.reservations.data.filter(r => r.status === 'pending')
    },
    {
        id: 'ready',
        title: 'Listas para Recoger',
        borderColor: 'border-t-green-500',
        bgColor: 'bg-green-50/50 dark:bg-green-900/10',
        reservations: props.reservations.data.filter(r => r.status === 'ready')
    },
    {
        id: 'collected',
        title: 'Entregadas (Préstamo Activo)',
        borderColor: 'border-t-blue-500',
        bgColor: 'bg-blue-50/50 dark:bg-blue-900/10',
        reservations: props.reservations.data.filter(r => r.status === 'collected')
    },
    {
        id: 'cancelled',
        title: 'Canceladas / Expiradas',
        borderColor: 'border-t-red-500',
        bgColor: 'bg-red-50/50 dark:bg-red-900/10',
        reservations: props.reservations.data.filter(r => ['cancelled', 'expired'].includes(r.status))
    }
]);

// ===============================================
// HELPER FUNCTIONS
// ===============================================

const getBook = (reservation: Reservation): Book | null => {
    if (reservation.physical_copy?.book) {
        return reservation.physical_copy.book;
    }
    if (reservation.book) {
        return reservation.book;
    }
    return null;
};

const getBookTitle = (reservation: Reservation): string => {
    const book = getBook(reservation);
    return book?.title || 'Sin título';
};

const getBookCoverUrl = (reservation: Reservation): string => {
    const book = getBook(reservation);
    return book?.cover_url || '/images/book-placeholder.svg';
};

const getCopyNumber = (reservation: Reservation): string | null => {
    return reservation.physical_copy?.copy_number || null;
};

const formatDate = (dateString: string | null): string => {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const formatDateShort = (dateString: string | null): string => {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        month: 'short',
        day: 'numeric',
    });
};

const getDaysRemaining = (expirationDate: string): number => {
    const today = new Date();
    const expiry = new Date(expirationDate);
    const diffTime = expiry.getTime() - today.getTime();
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
};

const getStatusBadge = (reservation: Reservation) => {
    const daysRemaining = getDaysRemaining(reservation.expiration_date);

    switch (reservation.status) {
        case 'pending':
            const queueInfo =
                reservation.queue_position && reservation.total_in_queue
                    ? ` - Posición ${reservation.queue_position}/${reservation.total_in_queue}`
                    : '';
            return {
                text: `En Cola de Espera${queueInfo}`,
                icon: Clock,
                class: 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 border border-yellow-300 dark:border-yellow-800',
            };
        case 'ready':
            if (daysRemaining <= 1) {
                return {
                    text: `Usuario Notificado - Expira Hoy`,
                    icon: AlertCircle,
                    class: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 border border-red-300 dark:border-red-800 animate-pulse',
                };
            } else if (daysRemaining <= 2) {
                return {
                    text: `Usuario Notificado - ${daysRemaining}d restantes`,
                    icon: Package,
                    class: 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 border border-orange-300 dark:border-orange-800',
                };
            }
            return {
                text: `Usuario Notificado - ${daysRemaining}d restantes`,
                icon: Package,
                class: 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 border border-green-300 dark:border-green-800',
            };
        case 'collected':
            return {
                text: 'Libro Entregado',
                icon: CheckCircle,
                class: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-300 dark:border-blue-800',
            };
        case 'expired':
            return {
                text: 'Expirado - No llegó a recoger',
                icon: XCircle,
                class: 'bg-gray-100 dark:bg-gray-900/30 text-gray-700 dark:text-gray-400 border border-gray-300 dark:border-gray-800',
            };
        case 'cancelled':
            return {
                text: 'Cancelado',
                icon: Ban,
                class: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 border border-red-300 dark:border-red-800',
            };
        default:
            return {
                text: 'Desconocido',
                icon: AlertCircle,
                class: 'bg-gray-100 dark:bg-gray-900/30 text-gray-700 dark:text-gray-400 border border-gray-300 dark:border-gray-800',
            };
    }
};

const getAvailableActions = (reservation: Reservation) => {
    switch (reservation.status) {
        case 'pending':
            return [
                {
                    label: 'Cancelar Reserva',
                    action: () => cancelReservation(reservation.id),
                    color: 'bg-red-600 hover:bg-red-700',
                    icon: XCircle,
                },
            ];
        case 'ready':
            return [
                {
                    label: 'Registrar Entrega',
                    action: () => convertToLoan(reservation.id),
                    color: 'bg-green-600 hover:bg-green-700',
                    icon: Package,
                },
                {
                    label: 'Cancelar Reserva',
                    action: () => cancelReservation(reservation.id),
                    color: 'bg-red-600 hover:bg-red-700',
                    icon: XCircle,
                },
            ];
        default:
            return [];
    }
};

// ===============================================
// ACTIONS
// ===============================================

const markAsReady = (reservationId: number) => {
    console.warn('markAsReady está deshabilitado. Use sistema FIFO automático.');
};

const convertToLoan = (reservationId: number) => {
    if (!confirm('¿El usuario está presente para recoger su libro? Se registrará la entrega y se creará el préstamo.')) return;

    processingId.value = reservationId;
    router.post(`/admin/reservations/${reservationId}/convert-to-loan`, {}, {
        preserveScroll: true,
        onFinish: () => { processingId.value = null; },
    });
};

const cancelReservation = (reservationId: number) => {
    if (!confirm('¿Cancelar esta reserva? Si estaba lista, la copia volverá a estar disponible y se notificará a la siguiente persona en cola.')) return;

    processingId.value = reservationId;
    router.post(`/admin/reservations/${reservationId}/cancel`, {}, {
        preserveScroll: true,
        onFinish: () => { processingId.value = null; },
    });
};

const applyFilters = () => {
    router.get('/admin/reservations', {
        status: selectedStatus.value || undefined,
        search: searchQuery.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    searchQuery.value = '';
    selectedStatus.value = '';
    router.get('/admin/reservations');
};

// ===============================================
// LÓGICA DRAG & DROP NATIVA
// ===============================================

const onDragStart = (event: DragEvent, reservation: Reservation) => {
    if (event.dataTransfer) {
        event.dataTransfer.setData('reservationId', reservation.id.toString());
        event.dataTransfer.setData('currentStatus', reservation.status);
    }
};

const onDrop = (event: DragEvent, targetColumnId: string) => {
    const resIdStr = event.dataTransfer?.getData('reservationId');
    if (!resIdStr) return;
    
    const resId = parseInt(resIdStr);
    const currentStatus = event.dataTransfer?.getData('currentStatus');

    // Mapeo: Arrastrar a 'collected' -> Registra Entrega
    if (targetColumnId === 'collected' && currentStatus === 'ready') {
        convertToLoan(resId);
    } 
    // Mapeo: Arrastrar a 'cancelled' -> Cancela Reserva
    else if (targetColumnId === 'cancelled' && ['pending', 'ready'].includes(currentStatus || '')) {
        cancelReservation(resId);
    }
};
</script>

<template>
    <AppLayout title="Gestión de Reservas" :breadcrumbs="breadcrumbs">

        <Head title="Gestión de Reservas" />

        <div class="container mx-auto max-w-7xl px-4 py-4 sm:py-8">
            <!-- Header -->
            <div class="mb-8">
                <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <div class="rounded-xl bg-purple-100 p-3 dark:bg-purple-900/30">
                            <Calendar class="h-8 w-8 text-purple-600 dark:text-purple-400" />
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-foreground">
                                Gestión de Reservas
                            </h1>
                            <p class="text-muted-foreground">
                                Administra la cola de reservas del sistema
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <!-- Toggle de Vistas con tema morado -->
                        <div class="flex items-center rounded-lg border border-border bg-card p-1 shadow-sm">
                            <button @click="viewMode = 'table'"
                                :class="viewMode === 'table' ? 'bg-purple-600 text-white' : 'text-muted-foreground hover:bg-muted'"
                                class="rounded px-3 py-1.5 transition-colors" title="Vista de Tabla">
                                <List class="h-4 w-4" />
                            </button>
                            <button @click="viewMode = 'kanban'"
                                :class="viewMode === 'kanban' ? 'bg-purple-600 text-white' : 'text-muted-foreground hover:bg-muted'"
                                class="rounded px-3 py-1.5 transition-colors" title="Vista Kanban">
                                <LayoutGrid class="h-4 w-4" />
                            </button>
                        </div>

                        <button @click="applyFilters"
                            class="inline-flex items-center gap-2 rounded-lg bg-purple-600 px-4 py-2 text-white transition-colors hover:bg-purple-700">
                            <RefreshCw class="h-4 w-4" />
                            Actualizar
                        </button>
                    </div>
                </div>

                <!-- Estadísticas (INTACTAS) -->
                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
                    <div class="rounded-xl border border-border bg-card p-4 shadow-sm">
                        <p class="mb-1 text-xs text-muted-foreground">Total</p>
                        <p class="text-2xl font-bold text-foreground">{{ stats.total }}</p>
                    </div>
                    <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 shadow-sm dark:border-yellow-800 dark:bg-yellow-900/20">
                        <p class="mb-1 text-xs text-yellow-700 dark:text-yellow-400">En Cola</p>
                        <p class="text-2xl font-bold text-yellow-900 dark:text-yellow-100">{{ stats.pending }}</p>
                    </div>
                    <div class="rounded-xl border border-green-200 bg-green-50 p-4 shadow-sm dark:border-green-800 dark:bg-green-900/20">
                        <p class="mb-1 text-xs text-green-700 dark:text-green-400">Listas</p>
                        <p class="text-2xl font-bold text-green-900 dark:text-green-100">{{ stats.ready }}</p>
                    </div>
                    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 shadow-sm dark:border-blue-800 dark:bg-blue-900/20">
                        <p class="mb-1 text-xs text-blue-700 dark:text-blue-400">Recogidas</p>
                        <p class="text-2xl font-bold text-blue-900 dark:text-blue-100">{{ stats.collected }}</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900/20">
                        <p class="mb-1 text-xs text-gray-700 dark:text-gray-400">Expiradas</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ stats.expired }}</p>
                    </div>
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 shadow-sm dark:border-red-800 dark:bg-red-900/20">
                        <p class="mb-1 text-xs text-red-700 dark:text-red-400">Canceladas</p>
                        <p class="text-2xl font-bold text-red-900 dark:text-red-100">{{ stats.cancelled }}</p>
                    </div>
                </div>
            </div>

            <!-- Alerta de Reservas Listas -->
            <div v-if="stats.ready > 0"
                class="mb-6 rounded-xl border border-orange-200 bg-orange-50 p-4 dark:border-orange-800 dark:bg-orange-900/20">
                <div class="flex items-center gap-3">
                    <AlertCircle class="h-5 w-5 shrink-0 text-orange-600 dark:text-orange-400" />
                    <div>
                        <p class="font-semibold text-orange-900 dark:text-orange-100">
                            {{ stats.ready }} {{ stats.ready === 1 ? 'usuario notificado' : 'usuarios notificados' }}
                        </p>
                        <p class="text-sm text-orange-700 dark:text-orange-300">
                            Estos usuarios fueron notificados de que su libro está apartado. Cuando lleguen a la biblioteca,
                            registra la entrega haciendo clic en "Registrar Entrega" o arrastrando su tarjeta a "Entregadas".
                        </p>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="mb-6 rounded-xl border border-border bg-card p-6 shadow-sm">
                <div class="mb-4 flex items-center gap-2">
                    <Filter class="h-5 w-5 text-muted-foreground" />
                    <h2 class="text-lg font-semibold text-foreground">Filtros</h2>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-foreground">
                            <Search class="mr-1 inline h-4 w-4" /> Buscar
                        </label>
                        <input v-model="searchQuery" type="text" placeholder="Usuario, DNI, libro..."
                            class="w-full rounded-lg border border-border bg-background px-4 py-2 text-foreground focus:border-transparent focus:ring-2 focus:ring-purple-500"
                            @keyup.enter="applyFilters" />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-foreground">Estado</label>
                        <select v-model="selectedStatus"
                            class="w-full rounded-lg border border-border bg-background px-4 py-2 text-foreground focus:border-transparent focus:ring-2 focus:ring-purple-500"
                            @change="applyFilters">
                            <option value="">Todos</option>
                            <option value="pending">En Cola</option>
                            <option value="ready">Listas</option>
                            <option value="collected">Recogidas</option>
                            <option value="expired">Expiradas</option>
                            <option value="cancelled">Canceladas</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button @click="applyFilters" class="rounded-lg bg-purple-600 px-6 py-2 font-medium text-white transition-colors hover:bg-purple-700">Aplicar</button>
                        <button v-if="hasFilters" @click="clearFilters" class="rounded-lg bg-muted px-6 py-2 font-medium text-muted-foreground transition-colors hover:bg-muted/80">Limpiar</button>
                    </div>
                </div>
            </div>

            <!-- VISTA KANBAN (DRAG & DROP) -->
            <div v-if="viewMode === 'kanban'" class="flex gap-4 overflow-x-auto pb-4 snap-x">
                <div v-for="col in kanbanColumns" :key="col.id" 
                    @dragover.prevent @dragenter.prevent @drop="onDrop($event, col.id)"
                    class="flex w-80 shrink-0 snap-center flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
                    :class="[col.borderColor, 'border-t-4']">
                    
                    <div class="flex items-center justify-between pb-2 border-b border-border/50">
                        <h3 class="font-semibold text-foreground">{{ col.title }}</h3>
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-muted text-xs font-medium text-muted-foreground">
                            {{ col.reservations.length }}
                        </span>
                    </div>

                    <div class="flex flex-col gap-3 min-h-[150px]">
                        <!-- Empty State por Columna -->
                        <div v-if="col.reservations.length === 0" class="flex flex-1 items-center justify-center rounded-lg border border-dashed border-border bg-muted/20 p-4">
                            <p class="text-xs text-muted-foreground text-center">Suelte la tarjeta aquí</p>
                        </div>

                        <!-- Tarjeta Kanban -->
                        <div v-for="reservation in col.reservations" :key="reservation.id" 
                            draggable="true" 
                            @dragstart="onDragStart($event, reservation)"
                            class="group relative flex cursor-grab flex-col gap-3 rounded-lg border border-border bg-background p-3 shadow-sm transition-all hover:border-purple-500/50 hover:shadow-md active:cursor-grabbing">
                            
                            <!-- Grip icon para indicar arrastre -->
                            <div class="absolute right-2 top-2 opacity-0 transition-opacity group-hover:opacity-100">
                                <GripVertical class="h-4 w-4 text-muted-foreground" />
                            </div>

                            <div class="flex items-center gap-2 pr-6">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-purple-100 dark:bg-purple-900/30">
                                    <User class="h-4 w-4 text-purple-600 dark:text-purple-400" />
                                </div>
                                <div class="overflow-hidden">
                                    <p class="truncate text-sm font-medium text-foreground">{{ reservation.user.name }} {{ reservation.user.last_name }}</p>
                                    <p class="text-xs text-muted-foreground">DNI: {{ reservation.user.dni }}</p>
                                </div>
                            </div>
                            
                            <div class="flex items-start gap-2 rounded-md bg-muted/30 p-2 relative">
                                <!-- Etiqueta de posición si está en cola -->
                                <div v-if="reservation.status === 'pending' && reservation.queue_position" 
                                    class="absolute -top-2 -right-2 flex h-6 w-6 items-center justify-center rounded-full bg-yellow-500 text-[10px] font-bold text-white shadow-sm">
                                    #{{ reservation.queue_position }}
                                </div>

                                <img :src="getBookCoverUrl(reservation)" 
                                     class="h-12 w-9 rounded object-cover shadow-sm" />
                                <div class="flex-1 overflow-hidden">
                                    <p class="line-clamp-2 text-xs font-medium text-foreground">{{ getBookTitle(reservation) }}</p>
                                    <p v-if="getCopyNumber(reservation)" class="text-[10px] text-muted-foreground">Copia #{{ getCopyNumber(reservation) }}</p>
                                </div>
                            </div>

                            <!-- Botones Rápidos en Kanban -->
                            <div class="mt-1 flex flex-wrap gap-2" v-if="getAvailableActions(reservation).length > 0">
                                <button v-for="(actionItem, index) in getAvailableActions(reservation)" :key="index" 
                                    @click="actionItem.action" :disabled="processingId === reservation.id" 
                                    :class="actionItem.color"
                                    class="flex-1 inline-flex justify-center items-center gap-1 rounded py-1.5 px-2 text-center text-xs font-medium text-white transition-colors disabled:opacity-50">
                                    <component :is="actionItem.icon" class="h-3 w-3" />
                                    {{ processingId === reservation.id ? '...' : actionItem.label }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- VISTA DE TABLA (CLÁSICA) -->
            <div v-else class="overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                <!-- AQUÍ VA EXACTAMENTE TU TABLA ORIGINAL INTACTA -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="border-b border-border bg-muted/50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-muted-foreground uppercase">Posición</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-muted-foreground uppercase">Usuario</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-muted-foreground uppercase">Libro</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-muted-foreground uppercase">Estado</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-muted-foreground uppercase">Reservado</th>
                                <th class="px-4 py-3 text-left text-xs font-medium tracking-wider text-muted-foreground uppercase">Expira</th>
                                <th class="px-4 py-3 text-right text-xs font-medium tracking-wider text-muted-foreground uppercase">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="reservation in reservations.data" :key="reservation.id" class="transition-colors hover:bg-muted/30">
                                <td class="px-4 py-4">
                                    <div v-if="reservation.status === 'pending' && reservation.queue_position" class="text-center">
                                        <div class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-yellow-100 dark:bg-yellow-900/30">
                                            <span class="font-bold text-yellow-700 dark:text-yellow-400">#{{ reservation.queue_position }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-muted-foreground">de {{ reservation.total_in_queue }}</p>
                                    </div>
                                    <span v-else class="text-muted-foreground">-</span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-purple-100 dark:bg-purple-900/30">
                                            <User class="h-5 w-5 text-purple-600 dark:text-purple-400" />
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-foreground">{{ reservation.user.name }} {{ reservation.user.last_name }}</p>
                                            <p class="text-xs text-muted-foreground">DNI: {{ reservation.user.dni }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <img :src="getBookCoverUrl(reservation)" :alt="getBookTitle(reservation)" class="h-14 w-10 rounded object-cover shadow-sm" />
                                        <div class="max-w-xs">
                                            <p class="line-clamp-2 text-sm font-medium text-foreground">{{ getBookTitle(reservation) }}</p>
                                            <p v-if="getCopyNumber(reservation)" class="text-xs text-muted-foreground">Copia #{{ getCopyNumber(reservation) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span :class="getStatusBadge(reservation).class" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap">
                                        <component :is="getStatusBadge(reservation).icon" class="h-3.5 w-3.5" />
                                        {{ getStatusBadge(reservation).text }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-sm text-muted-foreground">{{ formatDateShort(reservation.reservation_date) }}</td>
                                <td class="px-4 py-4 text-sm">
                                    <span v-if="reservation.status === 'ready'" :class="getDaysRemaining(reservation.expiration_date) <= 1 ? 'font-semibold text-red-600 dark:text-red-400' : getDaysRemaining(reservation.expiration_date) <= 2 ? 'text-orange-600 dark:text-orange-400' : 'text-muted-foreground'">
                                        {{ formatDateShort(reservation.expiration_date) }}
                                    </span>
                                    <span v-else class="text-muted-foreground">-</span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button v-for="(actionItem, index) in getAvailableActions(reservation)" :key="index" @click="actionItem.action" :disabled="processingId === reservation.id" :class="actionItem.color" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-white transition-colors disabled:cursor-not-allowed disabled:opacity-50">
                                            <component :is="actionItem.icon" class="h-3.5 w-3.5" />
                                            {{ processingId === reservation.id ? 'Procesando...' : actionItem.label }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="reservations.data.length === 0" class="mt-8 p-12 text-center border rounded-xl border-border bg-card">
                <Calendar class="mx-auto mb-4 h-16 w-16 text-muted-foreground opacity-50" />
                <h3 class="mb-2 text-xl font-semibold text-foreground">No se encontraron reservas</h3>
                <p class="text-muted-foreground">{{ hasFilters ? 'Intenta ajustar los filtros' : 'Aún no hay reservas en el sistema' }}</p>
            </div>

            <!-- Paginación -->
            <div v-if="reservations.last_page > 1" class="mt-4 border-t border-border px-6 py-4 bg-card rounded-xl">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-muted-foreground">Mostrando {{ reservations.data.length }} de {{ reservations.total }} reservas</p>
                    <div class="flex gap-2">
                        <Link v-for="page in reservations.last_page" :key="page" :href="`/admin/reservations?page=${page}`" :class="page === reservations.current_page ? 'bg-purple-600 text-white' : 'bg-muted text-muted-foreground hover:bg-muted/80'" class="rounded-lg px-3 py-1 text-sm font-medium transition-colors" preserve-state>
                            {{ page }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>