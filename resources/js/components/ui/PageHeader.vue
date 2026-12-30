<script setup lang="ts">
import { cn } from '@/lib/utils';

/**
 * The page's h1 with an optional description, and an actions slot that sits beside the
 * text on wide screens.
 */
const props = defineProps<{
    title: string;
    /** Id for the heading, so the section around it can be named with `aria-labelledby`. */
    headingId?: string;
    description?: string;
    class?: string;
}>();
</script>

<template>
    <header
        :class="
            cn(
                'flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between',
                props.class,
            )
        "
    >
        <div class="flex max-w-3xl flex-col gap-3">
            <h1
                :id="headingId"
                class="font-serif text-4xl tracking-tight text-balance text-ink lg:text-5xl"
            >
                {{ title }}
            </h1>
            <p v-if="description" class="text-base text-pretty text-ink-muted">
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.actions" class="flex shrink-0 items-center gap-3">
            <slot name="actions" />
        </div>
    </header>
</template>
