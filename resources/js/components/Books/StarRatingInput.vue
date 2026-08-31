<script setup lang="ts">
import { getRatingColorClasses } from '@/lib/ratingColors';
import { Star } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    modelValue: number;
}

const props = defineProps<Props>();
const emit = defineEmits<{ 'update:modelValue': [value: number] }>();

const hovered = ref(0);
const displayValue = computed(() => hovered.value || props.modelValue);
</script>

<template>
    <div class="flex items-center gap-1" @mouseleave="hovered = 0">
        <button
            v-for="star in 5"
            :key="star"
            type="button"
            class="transition-transform hover:scale-110"
            @mouseenter="hovered = star"
            @click="emit('update:modelValue', star)"
        >
            <Star
                class="h-8 w-8"
                :class="star <= displayValue ? [getRatingColorClasses(displayValue), 'fill-current'] : 'text-muted-foreground/30'"
            />
        </button>
    </div>
</template>