<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { formatShort } from '@/lib/money';
import type { ProductDetail, SharedProps } from '@/types/storefront';

const props = defineProps<{
    product: ProductDetail;
}>();

const page = usePage<SharedProps>();

/** Short answers a shopper would otherwise look for in the tabs. Only what the shop knows. */
const facts = computed(() => {
    const threshold = page.props.cart?.free_shipping_threshold;
    const { spf, pao_months, manufactured_in_name } = props.product;

    return [
        {
            label: 'Delivery',
            value: threshold && `Free over ${formatShort(threshold)}`,
        },
        { label: 'SPF', value: spf?.toLowerCase() !== 'none' && spf },
        {
            label: 'Once open',
            value: pao_months && `Keeps ${pao_months} months`,
        },
        { label: 'Made in', value: manufactured_in_name },
    ].filter((fact) => fact.value);
});
</script>

<template>
    <dl
        v-if="facts.length > 0"
        class="flex flex-wrap gap-x-8 gap-y-4 border-t border-border pt-5"
        aria-label="Key facts"
    >
        <div v-for="fact in facts" :key="fact.label">
            <dt class="text-xs text-ink-muted">{{ fact.label }}</dt>
            <dd class="text-sm font-medium text-ink">{{ fact.value }}</dd>
        </div>
    </dl>
</template>
