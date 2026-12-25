<script setup lang="ts">
import { computed } from 'vue';
import { ArrowLeftIcon, LoaderCircleIcon, LockIcon } from '@lucide/vue';
import PriceBreakdown from '@/components/storefront/checkout/PriceBreakdown.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { money } from '@/lib/money';
import { index as productsIndex } from '@/routes/products';
import type {
    AppliedPromotionData,
    DeliveryOptionItem,
    Money,
} from '@/types/storefront';

const props = defineProps<{
    itemCount: number;
    subtotal: Money;
    discount: Money;
    total: Money;
    appliedPromotion: AppliedPromotionData | null;
    qualifiesForFreeShipping: boolean;
    deliveryOptions: DeliveryOptionItem[];
    isSyncing: boolean;
    isNavigatingToCheckout: boolean;
    isEmpty: boolean;
}>();

const emit = defineEmits<{
    (e: 'checkout'): void;
}>();

/** The first (default) option's cost for this bag; free once the threshold is met. */
const estimatedShipping = computed<Money | null>(
    () => props.deliveryOptions[0]?.cost ?? null,
);

/** What the shopper would pay with that delivery, so the lines above add up to it. */
const estimatedTotal = computed<Money>(() =>
    money(
        props.total.cents + (estimatedShipping.value?.cents ?? 0),
        props.total.currency,
    ),
);
</script>

<template>
    <Card
        as="section"
        padding="lg"
        class="flex flex-col gap-6"
        aria-labelledby="cart-summary-heading"
    >
        <div class="flex items-center justify-between gap-4">
            <h2 id="cart-summary-heading" class="font-serif text-2xl text-ink">
                Order summary
            </h2>
            <Badge
                >{{ itemCount }} {{ itemCount === 1 ? 'item' : 'items' }}</Badge
            >
        </div>

        <PriceBreakdown
            :subtotal="subtotal"
            :discount="discount"
            :promo-code="appliedPromotion?.code"
            :shipping="estimatedShipping"
            :total="estimatedTotal"
            total-label="Estimated total"
            note="Prices include VAT. Delivery is confirmed at checkout."
        />

        <div class="flex flex-col gap-3">
            <Button
                size="lg"
                block
                :loading="isNavigatingToCheckout"
                :disabled="isEmpty"
                @click="emit('checkout')"
            >
                <template #icon>
                    <LockIcon class="size-4" aria-hidden="true" />
                </template>
                {{ isNavigatingToCheckout ? 'Securing bag' : 'Checkout' }}
            </Button>
            <p
                v-if="isSyncing"
                class="flex items-center justify-center gap-2 text-xs text-ink-subtle"
                role="status"
            >
                <LoaderCircleIcon
                    class="size-3 animate-spin"
                    aria-hidden="true"
                />
                Saving your bag…
            </p>
            <Button
                :href="productsIndex.url()"
                variant="link"
                class="self-center"
            >
                <template #icon>
                    <ArrowLeftIcon class="size-4" aria-hidden="true" />
                </template>
                Continue shopping
            </Button>
        </div>
    </Card>
</template>
