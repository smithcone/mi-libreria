<script setup lang="ts">
import { getRatingColorClasses } from '@/lib/ratingColors';
import { Star } from 'lucide-vue-next';

interface Props {
    rating: number;
    size?: 'sm' | 'md';
}

withDefaults(defineProps<Props>(), { size: 'sm' });
</script>

<template>
    <div class="flex items-center gap-0.5">
        <Star
            v-for="star in 5"
            :key="star"
            :class="[
                size === 'sm' ? 'h-4 w-4' : 'h-6 w-6',
                star <= Math.round(rating) ? [getRatingColorClasses(rating), 'fill-current'] : 'text-muted-foreground/30',
            ]"
        />
    </div>
</template>