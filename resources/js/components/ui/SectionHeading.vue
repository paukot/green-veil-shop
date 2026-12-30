<script setup lang="ts">
/** A section title on one row with a hairline and an optional link, for sections that follow each other. */
defineProps<{
    title: string;
    /** Id for the heading, so the section around it can be named with `aria-labelledby`. */
    headingId?: string;
    description?: string;
}>();
</script>

<template>
    <header class="flex flex-col gap-2">
        <div class="flex items-center gap-4 lg:gap-8">
            <h2
                :id="headingId"
                class="font-serif text-3xl tracking-tight text-balance text-ink lg:text-4xl"
            >
                {{ title }}
            </h2>
            <span class="h-px min-w-4 flex-1 bg-border" aria-hidden="true" />
            <div v-if="$slots.actions" class="shrink-0">
                <slot name="actions" />
            </div>
        </div>
        <p
            v-if="description"
            class="max-w-prose text-base text-pretty text-ink-muted"
        >
            {{ description }}
        </p>
    </header>
</template>
