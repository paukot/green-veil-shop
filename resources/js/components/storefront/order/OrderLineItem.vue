<script setup lang="ts">
import ProductThumbnail from '@/components/storefront/ProductThumbnail.vue';
import type { OrderItemData } from '@/types/storefront';

defineProps<{
    item: OrderItemData;
    /** Append the SKU to the quantity line. */
    showSku?: boolean;
}>();
</script>

<template>
    <li class="@container flex items-start gap-4 py-4">
        <ProductThumbnail :image="item.product_image" eager class="w-16" />
        <div class="flex min-w-0 flex-1 flex-col items-start gap-3">
            <div
                class="flex w-full flex-col gap-2 @2xs:flex-row @2xs:items-baseline @2xs:justify-between @2xs:gap-4"
            >
                <div class="flex min-w-0 flex-col gap-1">
                    <p class="font-serif text-lg leading-6 text-ink">
                        {{ item.product_name }}
                    </p>
                    <p v-if="item.variant_name" class="text-sm text-ink-muted">
                        {{ item.variant_name }}
                    </p>
                    <p class="text-xs text-ink-muted tabular-nums">
                        {{ item.quantity }} × {{ item.unit_price.formatted }}
                        <span v-if="showSku && item.sku" class="inline-block"
                            >· {{ item.sku }}</span
                        >
                    </p>
                </div>
                <p class="shrink-0 text-sm font-semibold text-ink tabular-nums">
                    {{ item.line_total.formatted }}
                </p>
            </div>
            <!-- Review button or status. Under the text, so it never squeezes the name on a phone. -->
            <slot />
        </div>
    </li>
</template>
