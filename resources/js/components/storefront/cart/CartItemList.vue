<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';
import { QuantityInput } from '@/components/form';
import { cartLineLabel } from '@/lib/formatters';
import type { CartItemData, Money } from '@/types/storefront';
import {
    BookmarkIcon,
    Trash2Icon,
    TriangleAlertIcon,
    XIcon,
} from '@lucide/vue';
import ProductThumbnail from '@/components/storefront/ProductThumbnail.vue';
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
    <div class="flex flex-col gap-4">
        <div
            v-if="warnings && warnings.length > 0"
            class="flex items-start gap-3 rounded-2xl border border-border-hover bg-accent-tint p-4"
            role="alert"
        >
            <TriangleAlertIcon
                class="mt-1 size-4 shrink-0 text-accent"
                aria-hidden="true"
            />
            <div class="flex flex-1 flex-col gap-1 text-sm text-accent">
                <p class="font-medium">Your bag was updated</p>
                <ul
                    class="flex flex-col gap-1 text-accent"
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
                class="-mt-1 -mr-1 text-accent hover:bg-accent-tint"
                @click="emit('dismiss-warnings')"
            >
                <XIcon class="size-4" aria-hidden="true" />
            </IconButton>
        </div>

        <Card v-if="freeShippingThreshold">
            <FreeShippingProgress :threshold="freeShippingThreshold" />
        </Card>

        <ul class="@container flex flex-col gap-4" aria-label="Bag items">
            <li
                v-for="item in items"
                :key="item.variant_id"
                :aria-labelledby="`bag-line-${item.variant_id}-name`"
                :data-variant-id="item.variant_id"
                class="flex gap-3 rounded-2xl border border-border bg-surface-raised p-4 shadow-satin @lg:gap-4 @lg:p-6"
            >
                <ProductThumbnail
                    :image="item.image"
                    :href="productShow.url(item.slug)"
                    class="w-24 self-start @lg:w-28"
                />

                <div class="flex min-w-0 flex-1 flex-col justify-between gap-3">
                    <!-- Narrow: the total sits under the name, beside the unit price. Wide: beside the name. -->
                    <div
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-4 gap-y-1"
                    >
                        <div
                            class="col-span-2 flex min-w-0 flex-col gap-1 @lg:col-span-1"
                        >
                            <Link
                                :id="`bag-line-${item.variant_id}-name`"
                                :href="productShow.url(item.slug)"
                                prefetch
                                class="font-serif text-lg leading-6 text-ink transition-colors hover:text-accent @lg:text-xl"
                            >
                                {{ item.name }}
                            </Link>
                            <p class="text-sm text-ink-muted">
                                {{ item.variant_name }}
                            </p>
                        </div>
                        <p class="text-xs text-ink-muted tabular-nums">
                            {{ item.price.formatted }} each
                        </p>
                        <p
                            class="text-right text-base font-semibold text-ink tabular-nums @lg:col-start-2 @lg:row-start-1 @lg:text-lg"
                        >
                            <span class="sr-only">Line total </span>
                            {{ item.line_total.formatted }}
                        </p>
                        <Badge
                            v-if="
                                item.available_quantity !== null &&
                                item.available_quantity <= 5
                            "
                            tone="warning"
                            class="col-span-2 mt-1 justify-self-start"
                        >
                            Only {{ item.available_quantity }} left
                        </Badge>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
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
                        <div class="-mr-2 flex items-center">
                            <IconButton
                                :label="`Save ${cartLineLabel(item)} for later`"
                                size="sm"
                                class="size-10 text-ink-muted hover:text-ink"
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
                                class="size-10 text-ink-muted hover:text-critical"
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
