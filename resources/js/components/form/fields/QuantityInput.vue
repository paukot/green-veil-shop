<script setup lang="ts">
import { MinusIcon, PlusIcon } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

interface Props {
    /** What is being counted (usually the product name), so each row's controls are distinct. */
    label?: string | null;
    min?: number;
    max?: number;
    disabled?: boolean;
    loading?: boolean;
    /** sm is a 2.5rem compact stepper; md matches 3rem buttons and inputs. */
    size?: 'sm' | 'md';
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: null,
    min: 1,
    max: 99,
    disabled: false,
    loading: false,
    size: 'md',
});

const model = defineModel<number>({ default: 1 });
const emit = defineEmits<{
    (e: 'change', value: number): void;
}>();

const groupLabel = computed(() =>
    props.label ? `Quantity of ${props.label}` : 'Quantity',
);
const decreaseLabel = computed(() =>
    props.label ? `Decrease quantity of ${props.label}` : 'Decrease quantity',
);
const increaseLabel = computed(() =>
    props.label ? `Increase quantity of ${props.label}` : 'Increase quantity',
);

function decrement() {
    if (props.disabled || props.loading || model.value <= props.min) return;
    model.value--;
    emit('change', model.value);
}

function increment() {
    if (props.disabled || props.loading || model.value >= props.max) return;
    model.value++;
    emit('change', model.value);
}
</script>

<template>
    <div
        :class="
            cn(
                'inline-flex shrink-0 items-center rounded-lg border border-border-strong bg-surface-raised',
                size === 'sm' ? 'h-10' : 'h-12',
                disabled || loading ? 'pointer-events-none opacity-50' : '',
                props.class,
            )
        "
        role="group"
        :aria-label="groupLabel"
        :aria-busy="loading || undefined"
    >
        <button
            type="button"
            @click="decrement"
            :disabled="disabled || loading || model <= min"
            :class="
                cn(
                    'flex h-full items-center justify-center rounded-l-[7px] text-ink-muted transition-colors hover:bg-surface-elevated hover:text-ink disabled:cursor-not-allowed disabled:opacity-30',
                    size === 'sm' ? 'w-10' : 'w-12',
                )
            "
            :aria-label="decreaseLabel"
        >
            <MinusIcon class="size-4" aria-hidden="true" />
        </button>

        <output
            :class="
                cn(
                    'text-center font-semibold text-ink tabular-nums select-none',
                    size === 'sm' ? 'w-7 text-sm' : 'w-8 text-sm',
                )
            "
            aria-label="Current quantity"
            aria-live="polite"
        >
            {{ model }}
        </output>

        <button
            type="button"
            @click="increment"
            :disabled="disabled || loading || model >= max"
            :class="
                cn(
                    'flex h-full items-center justify-center rounded-r-[7px] text-ink-muted transition-colors hover:bg-surface-elevated hover:text-ink disabled:cursor-not-allowed disabled:opacity-30',
                    size === 'sm' ? 'w-10' : 'w-12',
                )
            "
            :aria-label="increaseLabel"
        >
            <PlusIcon class="size-4" aria-hidden="true" />
        </button>
    </div>
</template>
