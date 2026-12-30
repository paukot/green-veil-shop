<script setup lang="ts">
import { computed, nextTick, ref, useId, watch } from 'vue';
import { TriangleAlertIcon } from '@lucide/vue';

const props = defineProps<{
    errors: Record<string, string | undefined>;
    /** The id of the input behind an error key; errors without one are listed as plain text. */
    fieldId?: (key: string) => string | null;
}>();

const summary = ref<HTMLElement | null>(null);
const titleId = useId();

const entries = computed(() =>
    Object.entries(props.errors)
        .filter((entry): entry is [string, string] => Boolean(entry[1]))
        .map(([key, message]) => ({
            key,
            message,
            target: props.fieldId ? props.fieldId(key) : key,
        })),
);

/**
 * A new set of errors (a failed submit) moves focus to the summary, so keyboard and screen
 * reader users land on the list of what to fix instead of staying on the submit button.
 */
watch(
    () => entries.value.map((entry) => entry.key).join('|'),
    async (keys) => {
        if (!keys) {
            return;
        }

        await nextTick();
        summary.value?.focus();
    },
);

function focusField(id: string): void {
    const field = document.getElementById(id);

    field?.scrollIntoView({ block: 'center' });
    field?.focus({ preventScroll: true });
}
</script>

<template>
    <div
        v-if="entries.length > 0"
        ref="summary"
        tabindex="-1"
        role="alert"
        :aria-labelledby="titleId"
        class="flex items-start gap-3 rounded-2xl border border-critical/30 bg-critical-tint p-4 text-sm text-critical outline-none focus-visible:ring-2 focus-visible:ring-critical"
    >
        <TriangleAlertIcon class="mt-1 size-4 shrink-0" aria-hidden="true" />
        <div class="flex flex-col gap-2">
            <p :id="titleId" class="font-medium">
                {{
                    entries.length === 1
                        ? 'Please fix this to continue:'
                        : `Please fix these ${entries.length} things to continue:`
                }}
            </p>
            <ul class="flex list-disc flex-col gap-1 pl-4">
                <li v-for="entry in entries" :key="entry.key">
                    <a
                        v-if="entry.target"
                        :href="`#${entry.target}`"
                        class="underline underline-offset-4"
                        @click.prevent="focusField(entry.target)"
                    >
                        {{ entry.message }}
                    </a>
                    <template v-else>{{ entry.message }}</template>
                </li>
            </ul>
        </div>
    </div>
</template>
