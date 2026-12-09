<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

interface Props {
    forId?: string;
    label?: string | null;
    required?: boolean;
    subtext?: string | null;
    /** Kept for API compatibility; every label now shares one style. */
    variant?: 'default' | 'uppercase';
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'default',
});

/**
 * The id the field's input points at with `aria-describedby`. The subtext sits beside the
 * label rather than inside it, so "(optional)" describes the control without becoming part
 * of its accessible name: `getByLabel('Phone')` keeps matching.
 */
const subtextId = computed(() =>
    props.forId ? `${props.forId}-subtext` : undefined,
);
</script>

<template>
    <div
        :class="
            cn(
                'mb-2 flex items-baseline gap-1 text-sm font-medium text-ink',
                props.class,
            )
        "
    >
        <label :for="forId">
            <slot>{{ label }}</slot>
            <span v-if="required" class="ml-1 text-clay-600" aria-hidden="true"
                >*</span
            >
        </label>
        <span
            v-if="subtext"
            :id="subtextId"
            class="text-xs font-normal text-ink-subtle"
        >
            {{ subtext.startsWith('(') ? subtext : `(${subtext})` }}
        </span>
    </div>
</template>
