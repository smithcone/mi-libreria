<script setup lang="ts">
import QRCode from 'qrcode';
import { ref, watch } from 'vue';

const props = defineProps<{
    value: string;
}>();

const qrImage = ref('');
const error = ref(false);

const generateQr = async () => {
    try {
        error.value = false;

        qrImage.value = await QRCode.toDataURL(props.value, {
            width: 280,
            margin: 2,
            errorCorrectionLevel: 'M',
        });
    } catch (e) {
        console.error('Error generando QR:', e);
        error.value = true;
    }
};

watch(
    () => props.value,
    generateQr,
    { immediate: true },
);
</script>

<template>
    <div class="flex flex-col items-center">
        <div class="rounded-xl border bg-white p-3 shadow-sm">
            <img
                v-if="qrImage"
                :src="qrImage"
                alt="Código QR de la adquisición"
                class="h-56 w-56"
            />

            <div
                v-else-if="error"
                class="flex h-56 w-56 items-center justify-center text-center text-sm text-red-600"
            >
                No se pudo generar el código QR.
            </div>

            <div
                v-else
                class="flex h-56 w-56 items-center justify-center text-sm text-gray-500"
            >
                Generando QR...
            </div>
        </div>
    </div>
</template>