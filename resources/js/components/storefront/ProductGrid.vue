<script setup lang="ts">
import type { ProductCardData } from '@/types/storefront';
import ProductCard from '@/components/storefront/ProductCard.vue';

withDefaults(
    defineProps<{
        products: ProductCardData[];
        /** Names the list, so each grid on a page can be told apart ("Featured products", "Related products"). */
        label?: string;
        /** Most columns to show. The grid counts its own width, so it needs fewer beside a sidebar. */
        columns?: 3 | 4;
    }>(),
    {
        label: 'Products',
        columns: 4,
    },
);
</script>

<template>
    <div v-if="products.length > 0" class="@container">
        <div
            role="list"
            :aria-label="label"
            :class="[
                'grid grid-cols-2 gap-3 @2xl:gap-6 @3xl:grid-cols-3',
                columns === 4 && '@6xl:grid-cols-4',
            ]"
        >
            <div v-for="product in products" :key="product.id" role="listitem">
                <ProductCard :product="product" />
            </div>
        </div>
    </div>
    <div v-else class="py-12 text-center text-sm text-ink-muted">
        No products available at the moment.
    </div>
</template>
