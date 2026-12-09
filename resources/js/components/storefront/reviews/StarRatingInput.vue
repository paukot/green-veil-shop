<script setup lang="ts">
import { StarIcon } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import InputError from '@/components/form/primitives/InputError.vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    name?: string;
    error?: string | null;
}>();

const model = defineModel<number | null>({ default: null });

const groupName = props.name ?? `rating-${useId()}`;
const errorId = `${groupName}-error`;
const hovered = ref<number | null>(null);

const LABELS = ['Poor', 'Fair', 'Good', 'Very good', 'Excellent'] as const;

/** The stars drawn filled: the hovered choice while pointing, else the current one. */
const shown = computed(() => hovered.value ?? model.value ?? 0);
</script>

<template>
    <fieldset
        class="flex flex-col gap-2"
        :aria-invalid="error ? true : undefined"
        :aria-describedby="error ? errorId : undefined"
    >
        <legend class="mb-2 text-sm font-medium text-ink">
            Your rating
            <span class="text-danger-700" aria-hidden="true">*</span>
        </legend>
        <div class="flex items-center gap-3">
            <div class="flex" @mouseleave="hovered = null">
                <label
                    v-for="(label, index) in LABELS"
                    :key="label"
                    class="cursor-pointer rounded-md p-1 has-focus-visible:ring-2 has-focus-visible:ring-rose-700"
                    @mouseenter="hovered = index + 1"
                >
                    <input
                        v-model="model"
                        type="radio"
                        class="sr-only"
                        aria-required="true"
                        :name="groupName"
                        :value="index + 1"
                    />
                    <StarIcon
                        :class="
                            cn(
                                'size-7 transition-colors',
                                index < shown
                                    ? 'text-clay-500'
                                    : 'text-cream-400',
                            )
                        "
                        fill="currentColor"
                        stroke-width="0"
                        aria-hidden="true"
                    />
                    <span class="sr-only">
                        {{ index + 1 }} star{{ index ? 's' : '' }}, {{ label }}
                    </span>
                </label>
            </div>
            <span class="text-sm text-ink-muted" aria-hidden="true">
                {{ shown ? LABELS[shown - 1] : 'Choose 1 to 5 stars' }}
            </span>
        </div>
        <InputError :id="errorId" :message="error" />
    </fieldset>
</template>
