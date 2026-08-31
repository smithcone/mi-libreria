<script setup lang="ts">
import { getRatingColorClasses } from '@/lib/ratingColors';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Check,
    Filter,
    Lock,
    MessageSquare,
    RotateCcw,
    ShieldCheck,
    Sparkles,
    ThumbsUp,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import StarRatingDisplay from './StarRatingDisplay.vue';
import StarRatingInput from './StarRatingInput.vue';

interface Review {
    id: number;
    rating: number;
    comment: string | null;
    created_at: string;
    user: { id: number; name: string };
}

interface Props {
    bookId: number;
    reviews: Review[];
    averageRating: number;
    reviewsCount: number;
    ratingDistribution: Record<number, number>;
    userReview: Review | null;
    hasAcquired?: boolean;
    canReview?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    hasAcquired: false,
    canReview: false,
});

const page = usePage();
const isEditing = ref(false);
const selectedStarFilter = ref<number | null>(null);
const helpfulMap = ref<Record<number, number>>({});
const userVotedMap = ref<Record<number, boolean>>({});

const isAuthenticated = computed(() => {
    return !!page.props.auth?.user;
});

const isAdmin = computed(() => {
    const user = page.props.auth?.user as any;
    return user?.roles?.includes('admin') || user?.user_type === 'admin';
});

function deleteAnyReview(reviewId: number) {
    if (!confirm('¿Seguro que deseas eliminar esta reseña como Administrador?')) return;

    router.delete(`/books/${props.bookId}/reviews/${reviewId}`, {
        preserveScroll: true,
    });
}

const form = useForm({
    rating: props.userReview?.rating ?? 0,
    comment: props.userReview?.comment ?? '',
});

// Sincronizar form si cambia userReview
watch(
    () => props.userReview,
    (newReview) => {
        if (newReview) {
            form.rating = newReview.rating;
            form.comment = newReview.comment ?? '';
        }
    },
    { immediate: true },
);

const showForm = computed(() => {
    return props.hasAcquired && (!props.userReview || isEditing.value);
});

const filteredReviews = computed(() => {
    if (!selectedStarFilter.value) {
        return props.reviews;
    }
    return props.reviews.filter((r) => r.rating === selectedStarFilter.value);
});

function toggleStarFilter(star: number) {
    if (selectedStarFilter.value === star) {
        selectedStarFilter.value = null;
    } else {
        selectedStarFilter.value = star;
    }
}

function clearStarFilter() {
    selectedStarFilter.value = null;
}

function toggleHelpful(reviewId: number) {
    if (userVotedMap.value[reviewId]) {
        helpfulMap.value[reviewId] = Math.max(0, (helpfulMap.value[reviewId] || 1) - 1);
        userVotedMap.value[reviewId] = false;
    } else {
        helpfulMap.value[reviewId] = (helpfulMap.value[reviewId] || 0) + 1;
        userVotedMap.value[reviewId] = true;
    }
}

function submit() {
    if (!form.rating) return;

    if (props.userReview) {
        form.put(`/books/${props.bookId}/reviews/${props.userReview.id}`, {
            preserveScroll: true,
            onSuccess: () => (isEditing.value = false),
        });
    } else {
        form.post(`/books/${props.bookId}/reviews`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                isEditing.value = false;
            },
        });
    }
}

function deleteReview() {
    if (!props.userReview) return;
    if (!confirm('¿Seguro que deseas eliminar tu reseña?')) return;

    router.delete(`/books/${props.bookId}/reviews/${props.userReview.id}`, {
        preserveScroll: true,
    });
}

function percentFor(star: number) {
    if (!props.reviewsCount) return 0;
    return Math.round(
        ((props.ratingDistribution[star] ?? 0) / props.reviewsCount) * 100,
    );
}
</script>

<template>
    <div id="reviews" class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <!-- Encabezado de la sección -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
            <h2 class="flex items-center gap-2 text-xl font-semibold text-foreground">
                <MessageSquare class="h-5 w-5 text-primary" />
                Reseñas de la comunidad
            </h2>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary">
                <ShieldCheck class="h-4 w-4" />
                Opiniones Verificadas
            </span>
        </div>

        <!-- Estadísticas Generales y Distribución de Estrellas -->
        <div class="mb-6 grid grid-cols-1 gap-6 rounded-xl border border-border bg-muted/20 p-5 sm:grid-cols-3 sm:items-center">
            <!-- Calificación Promedio -->
            <div class="flex flex-col items-center justify-center border-b border-border pb-4 sm:border-b-0 sm:border-r sm:pb-0">
                <span class="text-5xl font-extrabold tracking-tight" :class="getRatingColorClasses(averageRating)">
                    {{ averageRating ? averageRating.toFixed(1) : '—' }}
                </span>
                <div class="mt-2">
                    <StarRatingDisplay :rating="averageRating" size="md" />
                </div>
                <span class="mt-2 text-xs font-medium text-muted-foreground">
                    {{ reviewsCount }} {{ reviewsCount === 1 ? 'reseña' : 'reseñas' }} en total
                </span>
            </div>

            <!-- Desglose por Estrellas (Barras Interactivas con Filtro) -->
            <div class="space-y-2 sm:col-span-2">
                <p class="text-xs font-medium text-muted-foreground mb-1">
                    Filtrar por calificación:
                </p>
                <div
                    v-for="star in [5, 4, 3, 2, 1]"
                    :key="star"
                    @click="toggleStarFilter(star)"
                    class="group flex cursor-pointer items-center gap-3 rounded-lg p-1.5 text-xs sm:text-sm transition-all hover:bg-muted/80"
                    :class="{ 'bg-primary/10 ring-1 ring-primary/30': selectedStarFilter === star }"
                    :title="`Filtrar reseñas de ${star} estrellas`"
                >
                    <span class="flex w-10 items-center justify-end gap-1 font-semibold" :class="selectedStarFilter === star ? 'text-primary' : 'text-muted-foreground'">
                        {{ star }} <span class="text-amber-500">★</span>
                    </span>
                    <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-muted">
                        <div
                            class="h-full rounded-full transition-all duration-500"
                            :class="getRatingColorClasses(star).replace('text-', 'bg-')"
                            :style="{ width: percentFor(star) + '%' }"
                        />
                    </div>
                    <span class="w-14 text-right font-medium text-muted-foreground group-hover:text-foreground">
                        {{ ratingDistribution[star] ?? 0 }} ({{ percentFor(star) }}%)
                    </span>
                </div>
            </div>
        </div>

        <!-- ESTADOS DE PUBLICACIÓN SEGÚN ADQUISICIÓN Y AUTENTICACIÓN -->

        <!-- 1. Usuario NO Autenticado -->
        <div
            v-if="!isAuthenticated"
            class="mb-6 flex flex-col items-center justify-between gap-4 rounded-xl border border-dashed border-border bg-muted/30 p-5 sm:flex-row"
        >
            <div class="flex items-start gap-3">
                <div class="rounded-lg bg-primary/10 p-2.5 text-primary">
                    <Lock class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-foreground">¿Deseas calificar este libro?</h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        Inicia sesión con tu cuenta de lector para compartir tu opinión y acceder a las reseñas verificadas.
                    </p>
                </div>
            </div>
            <Link
                href="/login"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground shadow transition-colors hover:bg-primary/90"
            >
                Iniciar Sesión
            </Link>
        </div>

        <!-- 2. Usuario Autenticado pero NO ha adquirido el libro -->
        <div
            v-else-if="!hasAcquired"
            class="mb-6 rounded-xl border border-amber-500/20 bg-amber-500/5 p-5"
        >
            <div class="flex items-start gap-3.5">
                <div class="rounded-lg bg-amber-500/10 p-2.5 text-amber-600 dark:text-amber-400 mt-0.5">
                    <ShieldCheck class="h-5 w-5" />
                </div>
                <div class="flex-1">
                    <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-300">
                        Reseña exclusiva para lectores que han obtenido el libro
                    </h3>
                    <p class="mt-1 text-xs text-amber-800/80 dark:text-amber-300/80 leading-relaxed">
                        Para garantizar valoraciones 100% auténticas, solo los usuarios que hayan solicitado un préstamo físico o realizado una descarga digital de este libro pueden calificarlo.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Formulario de Reseña (Lector Verificado) -->
        <div
            v-if="showForm"
            class="mb-6 rounded-xl border border-primary/20 bg-primary/5 p-5 shadow-sm transition-all"
        >
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <Sparkles class="h-4 w-4 text-primary" />
                    <p class="text-sm font-semibold text-foreground">
                        {{ userReview ? 'Edita tu reseña' : '¡Comparte tu experiencia como lector verificado!' }}
                    </p>
                </div>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                    <ShieldCheck class="h-3.5 w-3.5" />
                    Lector Verificado
                </span>
            </div>

            <div class="my-3">
                <label class="mb-1.5 block text-xs font-medium text-muted-foreground">Tu puntuación:</label>
                <StarRatingInput v-model="form.rating" />
                <p v-if="form.errors.rating" class="mt-1.5 text-xs font-medium text-destructive">
                    {{ form.errors.rating }}
                </p>
            </div>

            <div class="mt-3">
                <label class="mb-1.5 block text-xs font-medium text-muted-foreground">Tu comentario (opcional):</label>
                <textarea
                    v-model="form.comment"
                    rows="3"
                    placeholder="¿Qué te pareció la lectura? ¿Recomendarías este libro a otros lectores?..."
                    class="w-full rounded-lg border border-input bg-background p-3 text-sm text-foreground shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                />
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    :disabled="form.processing || !form.rating"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow transition-colors hover:bg-primary/90 disabled:opacity-50 disabled:cursor-not-allowed"
                    @click="submit"
                >
                    <Check class="h-4 w-4" />
                    {{ userReview ? 'Actualizar Reseña' : 'Publicar Reseña' }}
                </button>
                <button
                    v-if="isEditing"
                    type="button"
                    class="rounded-lg border border-input bg-background px-4 py-2 text-sm font-medium text-foreground transition-colors hover:bg-muted"
                    @click="isEditing = false"
                >
                    Cancelar
                </button>
            </div>
        </div>

        <!-- 4. Reseña ya enviada por el usuario (Modo Lectura / Acciones) -->
        <div
            v-if="userReview && !isEditing"
            class="mb-6 rounded-xl border border-primary/30 bg-primary/5 p-5"
        >
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <p class="text-sm font-bold text-foreground">Tu reseña publicada</p>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-medium text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                            <ShieldCheck class="h-3 w-3" />
                            Lector Verificado
                        </span>
                    </div>
                    <StarRatingDisplay :rating="userReview.rating" />
                    <p v-if="userReview.comment" class="mt-2 text-sm text-foreground/90 leading-relaxed whitespace-pre-line">
                        {{ userReview.comment }}
                    </p>
                </div>
                <div class="flex items-center gap-3 pt-2 sm:pt-0">
                    <button
                        type="button"
                        class="text-xs font-semibold text-primary hover:underline"
                        @click="isEditing = true"
                    >
                        Editar
                    </button>
                    <span class="text-muted-foreground text-xs">•</span>
                    <button
                        type="button"
                        class="text-xs font-semibold text-destructive hover:underline"
                        @click="deleteReview"
                    >
                        Eliminar
                    </button>
                </div>
            </div>
        </div>

        <!-- LISTA DE RESEÑAS PÚBLICAS -->
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-muted-foreground">
                        Todas las opiniones ({{ reviews.length }})
                    </h3>
                    <span
                        v-if="selectedStarFilter"
                        class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary"
                    >
                        <Filter class="h-3 w-3" />
                        {{ selectedStarFilter }} estrellas ({{ filteredReviews.length }})
                    </span>
                </div>

                <button
                    v-if="selectedStarFilter"
                    type="button"
                    @click="clearStarFilter"
                    class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground hover:underline"
                >
                    <RotateCcw class="h-3 w-3" />
                    Mostrar todas
                </button>
            </div>

            <!-- Listado Filtrado de Reseñas -->
            <div v-if="filteredReviews.length" class="divide-y divide-border">
                <div
                    v-for="review in filteredReviews"
                    :key="review.id"
                    class="py-4 first:pt-2 last:pb-0"
                >
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-semibold text-foreground">
                                {{ review.user.name }}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-600 dark:text-emerald-400 border border-emerald-500/20">
                                <ShieldCheck class="h-3 w-3" />
                                Lector Verificado
                            </span>
                        </div>
                        <span class="text-xs text-muted-foreground">
                            {{ new Date(review.created_at).toLocaleDateString('es-PE', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                        </span>
                    </div>

                    <div class="mb-2">
                        <StarRatingDisplay :rating="review.rating" />
                    </div>

                    <p v-if="review.comment" class="text-sm leading-relaxed text-muted-foreground whitespace-pre-line">
                        {{ review.comment }}
                    </p>

                    <!-- Botón de Utilidad y Moderación Admin -->
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <button
                            type="button"
                            @click="toggleHelpful(review.id)"
                            class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                            :class="userVotedMap[review.id] ? 'bg-primary/10 text-primary border border-primary/20' : 'bg-muted/50 text-muted-foreground hover:bg-muted hover:text-foreground'"
                        >
                            <ThumbsUp class="h-3.5 w-3.5" :class="{ 'fill-current': userVotedMap[review.id] }" />
                            <span>{{ userVotedMap[review.id] ? 'Te pareció útil' : '¿Te resultó útil?' }}</span>
                            <span v-if="helpfulMap[review.id]" class="ml-1 font-bold">({{ helpfulMap[review.id] }})</span>
                        </button>

                        <button
                            v-if="isAdmin && review.user.id !== (page.props.auth?.user as any)?.id"
                            type="button"
                            @click="deleteAnyReview(review.id)"
                            class="inline-flex items-center gap-1 text-xs font-medium text-destructive hover:underline"
                            title="Eliminar como administrador"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            Eliminar (Admin)
                        </button>
                    </div>
                </div>
            </div>

            <!-- Empty State con filtro activo -->
            <div v-else-if="reviews.length && !filteredReviews.length" class="py-8 text-center">
                <Filter class="mx-auto h-8 w-8 text-muted-foreground/40 mb-2" />
                <p class="text-sm font-medium text-foreground">No hay reseñas con {{ selectedStarFilter }} estrellas.</p>
                <button
                    type="button"
                    @click="clearStarFilter"
                    class="mt-2 text-xs font-semibold text-primary hover:underline"
                >
                    Ver todas las reseñas ({{ reviews.length }})
                </button>
            </div>

            <!-- Empty State general -->
            <div v-else class="py-8 text-center">
                <MessageSquare class="mx-auto h-8 w-8 text-muted-foreground/40 mb-2" />
                <p class="text-sm font-medium text-foreground">Todavía no hay reseñas para este libro.</p>
                <p class="text-xs text-muted-foreground mt-1">¡Sé el primer lector en compartir su experiencia!</p>
            </div>
        </div>
    </div>
</template>