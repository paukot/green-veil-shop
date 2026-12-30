<script setup lang="ts">
import { LockIcon } from '@lucide/vue';
import ProductThumbnail from '@/components/storefront/ProductThumbnail.vue';
import PriceBreakdown from '@/components/storefront/checkout/PriceBreakdown.vue';
import PromotionsPanel from '@/components/storefront/checkout/PromotionsPanel.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import type {
    AppliedPromotionData,
    AvailablePromotionData,
    CartItemData,
    CartSummaryData,
    Money,
    PaymentOptionItem,
} from '@/types/storefront';

const props = withDefaults(
    defineProps<{
        /** Unique per rendered copy (e.g. `mobile` / `desktop`) so field ids never collide. */
        idPrefix?: string;
        items: CartItemData[];
        summary: CartSummaryData;
        appliedPromotion?: AppliedPromotionData | null;
        availablePromotions?: AvailablePromotionData[];
        selectedDelivery?: { name: string } | null;
        selectedPayment?: PaymentOptionItem | null;
        deliveryCost: Money | null;
        discount: Money;
        calculatedTotal: Money;
        /** VAT in the total for the chosen destination. */
        tax?: Money | null;
        taxRateBps?: number | null;
        processing: boolean;
        /** The mobile summary sits above the form, so it has no submit button of its own. */
        showSubmit?: boolean;
        /** The checkout form the submit button belongs to; the summary sits outside it. */
        formId?: string;
        /** Render without the card chrome (used inside the mobile accordion). */
        bare?: boolean;
    }>(),
    {
        idPrefix: 'summary',
        appliedPromotion: null,
        availablePromotions: () => [],
        selectedDelivery: null,
        selectedPayment: null,
        tax: null,
        taxRateBps: null,
        showSubmit: true,
        bare: false,
    },
);
</script>

<template>
    <component
        :is="bare ? 'div' : Card"
        class="flex flex-col gap-6"
        role="region"
        aria-label="Order summary"
    >
        <div v-if="!bare" class="flex items-center justify-between gap-4">
            <h2 class="font-serif text-2xl tracking-tight text-ink">
                Order summary
            </h2>
            <Badge>
                {{ summary.count }} {{ summary.count === 1 ? 'item' : 'items' }}
            </Badge>
        </div>

        <ul
            class="flex max-h-72 flex-col divide-y divide-border overflow-y-auto"
            aria-label="Order items"
        >
            <li
                v-for="item in items"
                :key="item.variant_id"
                :aria-labelledby="`${idPrefix}-line-${item.variant_id}-name`"
                :data-variant-id="item.variant_id"
                class="flex items-start gap-3 py-3 first:pt-0 last:pb-0"
            >
                <ProductThumbnail :image="item.image" class="w-14" />
                <div class="flex min-w-0 flex-1 flex-col gap-1">
                    <p
                        :id="`${idPrefix}-line-${item.variant_id}-name`"
                        class="font-serif text-base leading-5 text-ink"
                    >
                        {{ item.name }}
                    </p>
                    <p class="text-xs text-ink-muted">
                        {{ item.variant_name }}
                    </p>
                    <p class="text-xs text-ink-muted tabular-nums">
                        <span class="sr-only">Quantity </span
                        >{{ item.quantity }} ×
                        {{ item.price.formatted }}
                    </p>
                </div>
                <p class="text-sm font-semibold text-ink tabular-nums">
                    {{ item.line_total.formatted }}
                </p>
            </li>
        </ul>

        <div class="border-t border-border pt-6">
            <PriceBreakdown
                :subtotal="summary.subtotal"
                :discount="discount"
                :promo-code="appliedPromotion?.code"
                :shipping="deliveryCost"
                :total="calculatedTotal"
                :tax="tax"
                :tax-rate-bps="taxRateBps"
                :note="
                    selectedDelivery
                        ? `Delivery: ${selectedDelivery.name}`
                        : 'Prices include VAT'
                "
            />
        </div>

        <Button
            v-if="showSubmit"
            type="submit"
            :form="formId"
            size="lg"
            block
            :loading="processing"
        >
            <template #icon>
                <LockIcon class="size-4" aria-hidden="true" />
            </template>
            <span v-if="processing">Placing order</span>
            <span v-else-if="selectedPayment?.driver === 'stripe'">
                Continue to payment
            </span>
            <span v-else>Place order</span>
        </Button>

        <div class="border-t border-border pt-6">
            <PromotionsPanel
                :id-prefix="idPrefix"
                :applied-promotion="appliedPromotion"
                :available-promotions="availablePromotions"
            />
        </div>
    </component>
</template>
