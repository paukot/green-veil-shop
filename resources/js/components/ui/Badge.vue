<script setup lang="ts">
import { cn } from '@/lib/utils';

export type BadgeTone =
    | 'neutral'
    | 'brand'
    | 'accent'
    | 'success'
    | 'warning'
    | 'danger'
    | 'inverse';

const props = withDefaults(
    defineProps<{
        tone?: BadgeTone;
        class?: string;
    }>(),
    {
        tone: 'neutral',
    },
);

const toneClasses: Record<BadgeTone, string> = {
    neutral: 'border-border bg-surface-elevated text-ink-muted',
    brand: 'border-border-hover bg-accent-tint text-accent',
    accent: 'border-border-hover bg-accent-tint text-accent',
    success: 'border-sage/30 bg-sage-tint text-sage',
    warning: 'border-border-hover bg-accent-tint text-accent',
    danger: 'border-critical/30 bg-critical-tint text-critical',
    inverse: 'border-transparent bg-accent text-on-accent',
};
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex h-6 shrink-0 items-center gap-1 rounded-md border px-2 text-xs font-medium whitespace-nowrap select-none',
                toneClasses[tone],
                props.class,
            )
        "
    >
        <slot />
    </span>
</template>
