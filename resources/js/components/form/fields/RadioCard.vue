<script setup lang="ts">
import { computed, useId } from 'vue';
import RadioInput from '@/components/form/primitives/RadioInput.vue';
import { cn } from '@/lib/utils';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    value: string | number;
    name?: string;
    title?: string | null;
    subtitle?: string | null;
    description?: string | null;
    align?: 'center' | 'start';
    disabled?: boolean;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    align: 'center',
    disabled: false,
});

const model = defineModel<string | number>();
const isSelected = computed(() => model.value === props.value);

/**
 * The whole card is the label, which would make the radio's accessible name the title plus
 * price, subtitle and any demo text. Pointing the name at the title alone keeps it exact
 * ("Standard delivery"), and the rest becomes the description.
 */
const titleId = useId();
const detailsId = useId();
const trailingId = useId();
</script>

<template>
    <label
        :class="
            cn(
                'flex cursor-pointer justify-between gap-4 rounded-lg border p-4 transition-colors',
                align === 'center' ? 'items-center' : 'items-start',
                isSelected
                    ? 'border-rose-700 bg-rose-50 ring-1 ring-rose-700'
                    : 'border-border-strong bg-surface-raised hover:border-cream-400',
                disabled && 'cursor-not-allowed opacity-50',
                props.class,
            )
        "
    >
        <div
            :class="
                cn(
                    'flex gap-3',
                    align === 'center' ? 'items-center' : 'items-start',
                )
            "
        >
            <RadioInput
                v-bind="$attrs"
                v-model="model"
                :value="value"
                :name="name"
                :disabled="disabled"
                :aria-labelledby="titleId"
                :aria-describedby="`${detailsId} ${trailingId}`"
                :class="align === 'start' ? 'mt-1' : ''"
            />
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span :id="titleId">
                        <slot name="title">
                            <span class="text-sm font-medium text-ink">
                                {{ title }}
                            </span>
                        </slot>
                    </span>
                    <slot name="badge" />
                </div>

                <div :id="detailsId">
                    <slot name="subtitle">
                        <span
                            v-if="subtitle"
                            class="mt-1 block text-xs text-ink-muted"
                        >
                            {{ subtitle }}
                        </span>
                    </slot>

                    <slot name="description">
                        <span
                            v-if="description"
                            class="mt-1 block text-xs text-ink-subtle"
                        >
                            {{ description }}
                        </span>
                    </slot>
                </div>
            </div>
        </div>

        <div
            v-if="$slots.trailing"
            :id="trailingId"
            class="shrink-0 text-right"
        >
            <slot name="trailing" />
        </div>
    </label>
</template>
