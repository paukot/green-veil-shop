<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import type { Money } from '@/types/storefront';

const props = withDefaults(
    defineProps<{
        amount: Money;
        /** Original price; shown struck through when higher than `amount`. */
        compareAt?: Money | null;
        /** Prefix "from" when variants differ in price. */
        isFrom?: boolean;
        size?: 'sm' | 'md' | 'lg';
        class?: string;
    }>(),
    {
        compareAt: null,
        isFrom: false,
        size: 'md',
    },
);

const isDiscounted = computed(
    () => props.compareAt !== null && props.compareAt.cents > props.amount.cents,
);

const sizeClasses = {
    sm: 'text-sm',
    md: 'text-base',
    lg: 'text-3xl',
} as const;
</script>

<template>
    <p
        :class="cn('flex flex-wrap items-baseline gap-2', props.class)"
    >
        <span
            :class="
                cn(
                    'font-semibold tabular-nums',
                    sizeClasses[size],
                    isDiscounted ? 'text-clay-700' : 'text-ink',
                )
            "
        >
            <span v-if="isFrom" class="font-normal text-ink-subtle">from</span>
            {{ amount.formatted }}
        </span>
        <span v-if="isDiscounted" class="sr-only">was</span>
        <s
            v-if="isDiscounted && compareAt !== null"
            :class="
                cn(
                    'text-ink-subtle tabular-nums',
                    size === 'lg' ? 'text-base' : 'text-xs',
                )
            "
        >
            {{ compareAt.formatted }}
        </s>
    </p>
</template>
