<script setup lang="ts">
import { ChevronDownIcon } from '@lucide/vue';
import { useId } from 'vue';
import { cn } from '@/lib/utils';

defineProps<{
    title: string;
    /** Number of active selections, shown beside the title. */
    count?: number;
}>();

const isOpen = defineModel<boolean>('isOpen', { default: false });
const panelId = useId();
const buttonId = useId();
</script>

<template>
    <div class="border-b border-border py-3 first:pt-0">
        <button
            :id="buttonId"
            type="button"
            class="flex h-8 w-full items-center justify-between gap-2 text-left text-sm font-medium text-ink"
            :aria-expanded="isOpen"
            :aria-controls="panelId"
            @click="isOpen = !isOpen"
        >
            <span class="flex items-center gap-2">
                {{ title }}
                <span
                    v-if="count"
                    class="flex size-6 items-center justify-center rounded-md bg-accent-tint text-xs font-semibold text-accent"
                    aria-hidden="true"
                >
                    {{ count }}
                </span>
                <span v-if="count" class="sr-only">
                    ({{ count }} selected)
                </span>
            </span>
            <ChevronDownIcon
                :class="
                    cn(
                        'size-4 text-ink-muted transition-transform',
                        isOpen && 'rotate-180',
                    )
                "
                aria-hidden="true"
            />
        </button>
        <div
            v-show="isOpen"
            :id="panelId"
            role="region"
            :aria-labelledby="buttonId"
            class="mt-3 flex flex-col gap-3"
        >
            <slot />
        </div>
    </div>
</template>
