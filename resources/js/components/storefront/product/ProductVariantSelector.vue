<script setup lang="ts">
import { useId } from 'vue';
import { cn } from '@/lib/utils';
import type { ProductVariantItem } from '@/types/storefront';

defineProps<{
    variants?: ProductVariantItem[];
    selectedVariant: ProductVariantItem | null;
}>();

const emit = defineEmits<{
    (e: 'select', variant: ProductVariantItem): void;
}>();

const labelId = useId();
</script>

<template>
    <div v-if="variants && variants.length > 1" class="flex flex-col gap-3">
        <p class="flex items-baseline gap-2 text-sm">
            <span :id="labelId" class="font-medium text-ink">
                {{ variants.some((v) => v.color_hex) ? 'Shade' : 'Option' }}
            </span>
            <span v-if="selectedVariant" class="text-ink-muted">
                {{ selectedVariant.name }}
            </span>
        </p>

        <div
            class="flex flex-wrap items-center gap-3"
            role="radiogroup"
            :aria-labelledby="labelId"
        >
            <template v-for="variant in variants" :key="variant.id">
                <button
                    v-if="variant.color_hex"
                    type="button"
                    role="radio"
                    :aria-checked="selectedVariant?.id === variant.id"
                    :aria-label="
                        variant.is_in_stock
                            ? variant.name
                            : `${variant.name} (sold out)`
                    "
                    :title="variant.name"
                    :class="
                        cn(
                            'relative size-12 rounded-lg bg-clip-content transition-colors',
                            selectedVariant?.id === variant.id
                                ? 'border-2 border-accent p-0.5'
                                : 'border border-border-strong p-[3px] hover:border-ink-muted',
                            !variant.is_in_stock && 'opacity-40',
                        )
                    "
                    :style="{ backgroundColor: variant.color_hex }"
                    @click="emit('select', variant)"
                />
                <button
                    v-else
                    type="button"
                    role="radio"
                    :aria-checked="selectedVariant?.id === variant.id"
                    :class="
                        cn(
                            'inline-flex h-12 items-center rounded-lg border px-5 text-sm font-medium transition-colors',
                            selectedVariant?.id === variant.id
                                ? 'border-accent bg-accent-tint text-ink'
                                : 'border-border-strong text-ink hover:border-ink',
                            !variant.is_in_stock && 'line-through opacity-50',
                        )
                    "
                    @click="emit('select', variant)"
                >
                    {{ variant.name }}
                    <span v-if="!variant.is_in_stock" class="sr-only">
                        (sold out)
                    </span>
                </button>
            </template>
        </div>
    </div>
</template>
