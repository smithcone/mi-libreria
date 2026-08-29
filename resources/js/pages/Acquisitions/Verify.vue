<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    BookOpen,
    CheckCircle2,
    ShieldCheck,
    XCircle,
} from 'lucide-vue-next';

interface Acquisition {
    operation_code: string;

    operation_type:
        | 'physical_loan'
        | 'digital_download';

    issued_at: string;

    revoked: boolean;

    user: {
        name: string;
        dni: string;
    };

    book: {
        title: string;
        isbn: string | null;
    };

    loan: {
        status: string;
        barcode: string | null;
        loan_date: string | null;
        due_date: string | null;
    } | null;
}

const props = defineProps<{
    acquisition: Acquisition;
}>();

const formatDate = (date: string | null): string => {
    if (!date) {
        return 'No registrada';
    }

    return new Date(date).toLocaleString('es-PE', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const operationName =
    props.acquisition.operation_type === 'physical_loan'
        ? 'Préstamo físico'
        : 'Adquisición digital';

const loanStatuses: Record<string, string> = {
    pending_pickup: 'Pendiente de preparación',
    ready_for_pickup: 'Listo para recoger',
    active: 'Préstamo activo',
    overdue: 'Préstamo vencido',
    returned_pending: 'Devolución en verificación',
    returned: 'Devuelto',
    cancelled: 'Cancelado',
};

const currentStatus = props.acquisition.revoked
    ? 'QR revocado'
    : props.acquisition.loan
      ? (
            loanStatuses[
                props.acquisition.loan.status
            ] ?? props.acquisition.loan.status
        )
      : 'Adquisición registrada';
</script>

<template>
    <Head title="Verificación de adquisición" />

    <main
        class="min-h-screen bg-muted/30 px-4 py-10 sm:py-16"
    >
        <div class="mx-auto max-w-2xl">
            <!-- Encabezado -->
            <div class="mb-6 text-center">
                <ShieldCheck
                    class="mx-auto mb-3 h-12 w-12 text-primary"
                />

                <h1
                    class="text-3xl font-bold text-foreground"
                >
                    Verificación de adquisición
                </h1>

                <p class="mt-2 text-muted-foreground">
                    MIS Library
                </p>
            </div>

            <div
                class="overflow-hidden rounded-2xl border border-border bg-background shadow-sm"
            >
                <!-- Estado -->
                <div
                    class="border-b border-border p-6"
                    :class="
                        acquisition.revoked
                            ? 'bg-destructive/10'
                            : 'bg-green-500/10'
                    "
                >
                    <div class="flex items-center gap-3">
                        <XCircle
                            v-if="acquisition.revoked"
                            class="h-7 w-7 text-destructive"
                        />

                        <CheckCircle2
                            v-else
                            class="h-7 w-7 text-green-600"
                        />

                        <div>
                            <p
                                class="font-semibold text-foreground"
                            >
                                {{
                                    acquisition.revoked
                                        ? 'Código QR revocado'
                                        : 'Operación verificada'
                                }}
                            </p>

                            <p
                                class="text-sm text-muted-foreground"
                            >
                                {{
                                    acquisition.operation_code
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-6 p-6">
                    <!-- Usuario -->
                    <section>
                        <h2
                            class="mb-4 text-lg font-semibold text-foreground"
                        >
                            Usuario
                        </h2>

                        <div
                            class="grid gap-4 sm:grid-cols-2"
                        >
                            <div>
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Nombre
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{ acquisition.user.name }}
                                </p>
                            </div>

                            <div>
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    DNI
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{ acquisition.user.dni }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <hr class="border-border" />

                    <!-- Libro -->
                    <section>
                        <h2
                            class="mb-4 flex items-center gap-2 text-lg font-semibold text-foreground"
                        >
                            <BookOpen class="h-5 w-5" />

                            Libro
                        </h2>

                        <div class="space-y-4">
                            <div>
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Título
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{ acquisition.book.title }}
                                </p>
                            </div>

                            <div v-if="acquisition.book.isbn">
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    ISBN
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{ acquisition.book.isbn }}
                                </p>
                            </div>
                        </div>
                    </section>

                    <hr class="border-border" />

                    <!-- Operación -->
                    <section>
                        <h2
                            class="mb-4 text-lg font-semibold text-foreground"
                        >
                            Operación
                        </h2>

                        <div
                            class="grid gap-4 sm:grid-cols-2"
                        >
                            <div>
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Tipo
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{ operationName }}
                                </p>
                            </div>

                            <div>
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Estado
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{ currentStatus }}
                                </p>
                            </div>

                            <div>
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Fecha de operación
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{
                                        formatDate(
                                            acquisition.issued_at,
                                        )
                                    }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    acquisition.loan?.barcode
                                "
                            >
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Ejemplar
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{
                                        acquisition.loan.barcode
                                    }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    acquisition.loan?.loan_date
                                "
                            >
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Fecha de préstamo
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{
                                        formatDate(
                                            acquisition.loan
                                                .loan_date,
                                        )
                                    }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    acquisition.loan?.due_date
                                "
                            >
                                <p
                                    class="text-sm text-muted-foreground"
                                >
                                    Fecha de devolución
                                </p>

                                <p
                                    class="font-medium text-foreground"
                                >
                                    {{
                                        formatDate(
                                            acquisition.loan
                                                .due_date,
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <p
                class="mt-5 text-center text-xs text-muted-foreground"
            >
                Este código únicamente permite verificar la
                operación. No permite acceder a la cuenta,
                descargar archivos ni modificar el préstamo.
            </p>
        </div>
    </main>
</template>