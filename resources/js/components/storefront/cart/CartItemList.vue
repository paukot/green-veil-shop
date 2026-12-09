<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';
import { QuantityInput } from '@/components/form';
import { cartLineLabel } from '@/lib/formatters';
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';
import type { CartItemData, Money } from '@/types/storefront';
import {
    BookmarkIcon,
    Trash2Icon,
    TriangleAlertIcon,
    XIcon,
} from '@lucide/vue';
import FreeShippingProgress from '@/components/storefront/cart/FreeShippingProgress.vue';
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import IconButton from '@/components/ui/IconButton.vue';

defineProps<{
    items: CartItemData[];
    warnings?: string[];
    /** Null when no option ships free, which hides the free-delivery bar. */
    freeShippingThreshold: Money | null;
}>();

const emit = defineEmits<{
    (e: 'dismiss-warnings'): void;
    (e: 'update-quantity', variantId: number, quantity: number): void;
    (e: 'remove-item', variantId: number): void;
    (e: 'save-for-later', variantId: number): void;
}>();
</script>

<template>
    <div class="flex flex-col gap-6">
        <div
            v-if="warnings && warnings.length > 0"
            class="flex items-start gap-3 rounded-2xl border border-warning-200 bg-warning-50 p-4"
            role="alert"
        >
            <TriangleAlertIcon
                class="mt-1 size-4 shrink-0 text-warning-600"
                aria-hidden="true"
            />
            <div class="flex flex-1 flex-col gap-1 text-sm text-warning-800">
                <p class="font-medium">Your bag was updated</p>
                <ul
                    class="flex flex-col gap-1 text-warning-700"
                    aria-label="Bag warnings"
                >
                    <li v-for="(warn, idx) in warnings" :key="idx">
                        {{ warn }}
                    </li>
                </ul>
            </div>
            <IconButton
                label="Dismiss bag warnings"
                size="sm"
                class="-mt-1 -mr-1 text-warning-700 hover:bg-warning-100"
                @click="emit('dismiss-warnings')"
            >
                <XIcon class="size-4" aria-hidden="true" />
            </IconButton>
        </div>

        <Card v-if="freeShippingThreshold">
            <FreeShippingProgress :threshold="freeShippingThreshold" />
        </Card>

        <ul
            class="flex flex-col divide-y divide-border border-y border-border"
            aria-label="Bag items"
        >
            <li
                v-for="item in items"
                :key="item.variant_id"
                :aria-labelledby="`bag-line-${item.variant_id}-name`"
                :data-variant-id="item.variant_id"
                class="flex gap-4 py-6 sm:gap-6"
            >
                <Link
                    :href="productShow.url(item.slug)"
                    prefetch
                    aria-hidden="true"
                    tabindex="-1"
                    class="size-24 shrink-0 overflow-hidden rounded-lg bg-surface-sunken sm:size-32"
                >
                    <img
                        v-if="item.image"
                        :src="resolveStorageUrl(item.image)"
                        alt=""
                        class="size-full object-cover"
                        loading="lazy"
                        @error="showPlaceholderOnError"
                    />
                </Link>

                <div class="flex min-w-0 flex-1 flex-col gap-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex min-w-0 flex-col gap-1">
                            <p
                                v-if="item.category"
                                class="text-xs font-semibold tracking-wider text-ink-subtle uppercase"
                            >
                                {{ item.category.name }}
                            </p>
                            <Link
                                :id="`bag-line-${item.variant_id}-name`"
                                :href="productShow.url(item.slug)"
                                prefetch
                                class="font-serif text-lg leading-6 text-ink hover:text-rose-800"
                            >
                                {{ item.name }}
                            </Link>
                            <p class="text-sm text-ink-muted">
                                {{ item.variant_name }}
                            </p>
                            <p class="text-sm text-ink-muted tabular-nums">
                                {{ item.price.formatted }} each
                            </p>
                            <Badge
                                v-if="
                                    item.available_quantity !== null &&
                                    item.available_quantity <= 5
                                "
                                tone="warning"
                                class="self-start"
                            >
                                Only {{ item.available_quantity }} left
                            </Badge>
                        </div>
                        <p
                            class="text-base font-semibold text-ink tabular-nums"
                        >
                            <span class="sr-only">Line total </span>
                            {{ item.line_total.formatted }}
                        </p>
                    </div>

                    <div
                        class="mt-auto flex items-center justify-between gap-2"
                    >
                        <QuantityInput
                            size="sm"
                            :label="cartLineLabel(item)"
                            :model-value="item.quantity"
                            :min="1"
                            :max="item.available_quantity ?? 99"
                            @change="
                                (qty) =>
                                    emit(
                                        'update-quantity',
                                        item.variant_id,
                                        qty,
                                    )
                            "
                        />
                        <div class="flex items-center gap-2">
                            <IconButton
                                :label="`Save ${cartLineLabel(item)} for later`"
                                size="sm"
                                @click="emit('save-for-later', item.variant_id)"
                            >
                                <BookmarkIcon
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </IconButton>
                            <IconButton
                                :label="`Remove ${cartLineLabel(item)} from bag`"
                                size="sm"
                                class="hover:text-danger-600"
                                @click="emit('remove-item', item.variant_id)"
                            >
                                <Trash2Icon class="size-4" aria-hidden="true" />
                            </IconButton>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</template>
