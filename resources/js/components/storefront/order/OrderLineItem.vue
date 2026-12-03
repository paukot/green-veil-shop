<script setup lang="ts">
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';
import type { OrderItemData } from '@/types/storefront';

defineProps<{
    item: OrderItemData;
    /** Append the SKU to the quantity line. */
    showSku?: boolean;
}>();
</script>

<template>
    <li class="flex items-center gap-4 py-4">
        <div
            class="size-16 shrink-0 overflow-hidden rounded-lg bg-surface-sunken"
        >
            <img
                v-if="item.product_image"
                :src="resolveStorageUrl(item.product_image)"
                :alt="item.product_name"
                class="size-full object-cover"
                @error="showPlaceholderOnError"
            />
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <p class="truncate text-sm font-medium text-ink">
                {{ item.product_name }}
            </p>
            <p
                v-if="item.variant_name"
                class="truncate text-xs text-ink-subtle"
            >
                {{ item.variant_name }}
            </p>
            <p class="text-xs text-ink-subtle tabular-nums">
                {{ item.quantity }} × {{ item.unit_price.formatted }}
                <template v-if="showSku && item.sku">· {{ item.sku }}</template>
            </p>
        </div>
        <div class="flex shrink-0 flex-col items-end gap-2">
            <p class="text-sm font-semibold text-ink tabular-nums">
                {{ item.line_total.formatted }}
            </p>
            <slot />
        </div>
    </li>
</template>
