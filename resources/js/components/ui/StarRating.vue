<script setup lang="ts">
import { StarIcon } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        /** 0–5; fractions fill part of a star. */
        value: number;
        size?: 'xs' | 'sm' | 'md' | 'lg';
        class?: string;
    }>(),
    {
        size: 'sm',
    },
);

const MAX = 5;

const sizeClasses = {
    xs: 'size-3',
    sm: 'size-3.5',
    md: 'size-4',
    lg: 'size-5',
} as const;

const filledPercent = computed(
    () => (Math.min(Math.max(props.value, 0), MAX) / MAX) * 100,
);

const label = computed(
    () => `Rated ${Number(props.value.toFixed(1))} out of ${MAX}`,
);
</script>

<template>
    <span
        role="img"
        :aria-label="label"
        :class="cn('relative inline-flex shrink-0', props.class)"
    >
        <span class="flex text-cream-400" aria-hidden="true">
            <StarIcon
                v-for="n in MAX"
                :key="n"
                :class="sizeClasses[size]"
                fill="currentColor"
                stroke-width="0"
            />
        </span>
        <span
            class="absolute inset-y-0 left-0 flex overflow-hidden text-clay-500"
            :style="{ width: `${filledPercent}%` }"
            aria-hidden="true"
        >
            <StarIcon
                v-for="n in MAX"
                :key="n"
                :class="cn('shrink-0', sizeClasses[size])"
                fill="currentColor"
                stroke-width="0"
            />
        </span>
    </span>
</template>
