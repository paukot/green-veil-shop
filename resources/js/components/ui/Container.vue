<script setup lang="ts">
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        /** default for pages, narrow for reading and single-column flows. */
        size?: 'default' | 'narrow' | 'compact';
        as?: string;
        class?: string;
    }>(),
    {
        size: 'default',
        as: 'div',
    },
);

const sizeClasses = {
    default: 'max-w-324',
    narrow: 'max-w-3xl',
    compact: 'max-w-md',
} as const;
</script>

<template>
    <component
        :is="as"
        :class="
            cn(
                'mx-auto w-full px-5 sm:px-8 lg:px-12',
                sizeClasses[size],
                props.class,
            )
        "
    >
        <slot />
    </component>
</template>
