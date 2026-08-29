<script setup lang="ts">
import AcquisitionQr from '@/components/AcquisitionQr.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BookOpen,
    Download,
    ExternalLink,
    QrCode,
} from 'lucide-vue-next';

interface Acquisition {
    public_id: string;
    operation_code: string;
    operation_type: 'physical_loan' | 'digital_download';
    issued_at: string;
    revoked: boolean;
    verification_url: string;

    book: {
        id: number;
        title: string;
        isbn: string | null;
        cover_url: string | null;
    };

    loan: {
        status: string;
        barcode: string | null;
        loan_date: string | null;
        due_date: string | null;
    } | null;
}

defineProps<{
    acquisitions: Acquisition[];
}>();

const breadcrumbs = [
    {
        title: 'Inicio',
        href: '/dashboard',
    },
    {
        title: 'Mis adquisiciones',
        href: '/acquisitions',
    },
];

const formatDate = (date: string): string => {
    return new Date(date).toLocaleString('es-PE', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const operationName = (type: Acquisition['operation_type']): string => {
    return type === 'physical_loan'
        ? 'Préstamo físico'
        : 'Adquisición digital';
};

const statusName = (acquisition: Acquisition): string => {
    if (acquisition.revoked) {
        return 'QR revocado';
    }

    if (!acquisition.loan) {
        return 'Adquisición registrada';
    }

    const statuses: Record<string, string> = {
        pending_pickup: 'Pendiente de preparación',
        ready_for_pickup: 'Listo para recoger',
        active: 'Préstamo activo',
        overdue: 'Préstamo vencido',
        returned_pending: 'Devolución pendiente',
        returned: 'Devuelto',
        cancelled: 'Cancelado',
    };

    return statuses[acquisition.loan.status] ?? acquisition.loan.status;
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Mis adquisiciones" />

        <div class="container mx-auto max-w-7xl px-4 py-4 sm:py-8">
            <!-- Encabezado -->
            <div class="mb-6 sm:mb-8">
                <div class="flex items-center gap-3">
                    <div class="rounded-xl bg-primary/10 p-2.5 sm:p-3 shrink-0">
                        <QrCode class="h-6 w-6 sm:h-8 sm:w-8 text-primary" />
                    </div>

                    <div>
                        <h1 class="text-2xl sm:text-3xl font-bold text-foreground">
                            Mis adquisiciones
                        </h1>

                        <p class="text-muted-foreground text-sm sm:text-base">
                            Consulta el QR único generado para cada operación.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Sin adquisiciones -->
            <div
                v-if="acquisitions.length === 0"
                class="rounded-xl border border-dashed border-border bg-card p-12 text-center"
            >
                <QrCode
                    class="mx-auto mb-4 h-12 w-12 text-muted-foreground"
                />

                <h2 class="text-lg font-semibold text-foreground">
                    Aún no tienes adquisiciones con QR
                </h2>

                <p class="mt-2 text-muted-foreground">
                    Cuando realices un nuevo préstamo o una descarga digital,
                    aparecerá aquí.
                </p>

                <Link
                    href="/books"
                    class="mt-5 inline-block font-medium text-primary hover:underline"
                >
                    Ir al catálogo
                </Link>
            </div>

            <!-- Adquisiciones -->
            <div
                v-else
                class="grid gap-6 lg:grid-cols-2"
            >
                <article
                    v-for="acquisition in acquisitions"
                    :key="acquisition.public_id"
                    class="overflow-hidden rounded-xl border border-border bg-card shadow-sm"
                >
                    <!-- Header -->
                    <div class="border-b border-border p-5">
                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div>
                                <h2
                                    class="text-xl font-semibold text-foreground"
                                >
                                    {{ acquisition.book.title }}
                                </h2>

                                <p class="mt-1 text-sm text-muted-foreground">
                                    {{ acquisition.operation_code }}
                                </p>
                            </div>

                            <div
                                class="inline-flex w-fit items-center gap-2 rounded-full border border-border px-3 py-1 text-sm"
                            >
                                <BookOpen
                                    v-if="
                                        acquisition.operation_type ===
                                        'physical_loan'
                                    "
                                    class="h-4 w-4"
                                />

                                <Download
                                    v-else
                                    class="h-4 w-4"
                                />

                                {{
                                    operationName(
                                        acquisition.operation_type,
                                    )
                                }}
                            </div>
                        </div>
                    </div>

                    <!-- Contenido -->
                    <div
                        class="grid gap-6 p-5 md:grid-cols-[1fr_auto]"
                    >
                        <div class="space-y-4">
                            <div>
                                <p
                                    class="text-xs font-medium uppercase tracking-wide text-muted-foreground"
                                >
                                    Fecha de operación
                                </p>

                                <p class="mt-1 font-medium text-foreground">
                                    {{ formatDate(acquisition.issued_at) }}
                                </p>
                            </div>

                            <div>
                                <p
                                    class="text-xs font-medium uppercase tracking-wide text-muted-foreground"
                                >
                                    Estado
                                </p>

                                <p class="mt-1 font-medium text-foreground">
                                    {{ statusName(acquisition) }}
                                </p>
                            </div>

                            <div v-if="acquisition.book.isbn">
                                <p
                                    class="text-xs font-medium uppercase tracking-wide text-muted-foreground"
                                >
                                    ISBN
                                </p>

                                <p class="mt-1 font-medium text-foreground">
                                    {{ acquisition.book.isbn }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    acquisition.operation_type ===
                                        'physical_loan' &&
                                    acquisition.loan?.barcode
                                "
                            >
                                <p
                                    class="text-xs font-medium uppercase tracking-wide text-muted-foreground"
                                >
                                    Ejemplar
                                </p>

                                <p class="mt-1 font-medium text-foreground">
                                    {{ acquisition.loan.barcode }}
                                </p>
                            </div>

                            <div v-if="acquisition.loan?.due_date">
                                <p
                                    class="text-xs font-medium uppercase tracking-wide text-muted-foreground"
                                >
                                    Fecha de devolución
                                </p>

                                <p class="mt-1 font-medium text-foreground">
                                    {{
                                        formatDate(
                                            acquisition.loan.due_date,
                                        )
                                    }}
                                </p>
                            </div>

                            <a
                                :href="acquisition.verification_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 font-medium text-primary hover:underline"
                            >
                                Abrir verificación

                                <ExternalLink class="h-4 w-4" />
                            </a>
                        </div>

                        <div class="flex justify-center">
                            <AcquisitionQr
                                :value="acquisition.verification_url"
                            />
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </AppLayout>
</template>