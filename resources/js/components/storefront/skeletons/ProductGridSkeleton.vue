<script setup lang="ts">
import ProductCardSkeleton from '@/components/storefront/skeletons/ProductCardSkeleton.vue';

withDefaults(
    defineProps<{
        count?: number;
        /** Match the grid this stands in for. */
        columns?: 3 | 4;
    }>(),
    {
        count: 12,
        columns: 4,
    },
);
</script>

<template>
    <div class="@container" role="status" aria-label="Loading products">
        <div
            :class="[
                'grid grid-cols-2 gap-3 @2xl:gap-6 @3xl:grid-cols-3',
                columns === 4 && '@6xl:grid-cols-4',
            ]"
        >
            <ProductCardSkeleton v-for="i in count" :key="i" />
        </div>
    </div>
</template>
