<script setup lang="ts">
import { computed } from 'vue';
import type { ProductDetail } from '@/types/storefront';

const props = defineProps<{
    product: ProductDetail;
}>();

/** What the formula is for and what is in it, as plain lists. */
const attributes = computed(() =>
    [
        { label: 'Skin type', items: props.product.skin_types },
        { label: 'Benefits', items: props.product.effects },
        { label: 'Actives', items: props.product.ingredients },
        { label: 'Claims', items: props.product.claims },
    ]
        .map(({ label, items }) => ({
            label,
            value: (items ?? []).map((item) => item.name).join(', '),
        }))
        .filter((attribute) => attribute.value),
);
</script>

<template>
    <dl
        v-if="attributes.length > 0"
        class="grid gap-x-8 gap-y-5 border-t border-border p-5 text-sm sm:grid-cols-2 sm:p-8 lg:auto-cols-fr lg:grid-flow-col lg:grid-cols-none lg:p-7"
        aria-label="Product benefits and attributes"
    >
        <div
            v-for="attribute in attributes"
            :key="attribute.label"
            class="flex flex-col gap-1"
        >
            <dt class="text-xs text-ink-muted">{{ attribute.label }}</dt>
            <dd class="text-pretty text-ink">{{ attribute.value }}</dd>
        </div>
    </dl>
</template>
