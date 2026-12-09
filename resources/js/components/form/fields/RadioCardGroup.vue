<script setup lang="ts">
import { useId } from 'vue';
import InputError from '@/components/form/primitives/InputError.vue';
import { cn } from '@/lib/utils';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    label?: string | null;
    error?: string | null;
    wrapperClass?: string;
    class?: string;
}

const props = defineProps<Props>();
const labelId = useId();
const errorId = useId();
</script>

<template>
    <div :class="cn('w-full', wrapperClass)">
        <p v-if="label" :id="labelId" class="mb-3 text-sm font-medium text-ink">
            {{ label }}
        </p>

        <div
            role="radiogroup"
            v-bind="$attrs"
            :aria-labelledby="label ? labelId : undefined"
            :aria-invalid="Boolean(error) || undefined"
            :aria-describedby="error ? errorId : undefined"
            :class="cn('space-y-3', props.class)"
        >
            <slot />
        </div>

        <InputError :id="errorId" :message="error" />
    </div>
</template>
