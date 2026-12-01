<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import { formatTaxRate } from '@/lib/money';
import type { Money } from '@/types/storefront';

/**
 * The subtotal → savings → delivery → total table shared by the bag, mini bag and checkout.
 */
const props = withDefaults(
    defineProps<{
        subtotal: Money;
        discount?: Money | null;
        promoCode?: string | null;
        /** Delivery cost; zero shows "Free", null shows "At checkout". */
        shipping?: Money | null;
        /** VAT included in the total, shown as a note when known. */
        tax?: Money | null;
        /** The rate it was worked out at, in basis points. */
        taxRateBps?: number | null;
        total: Money;
        totalLabel?: string;
        note?: string;
        /** Prefix for test IDs (`<prefix>-total`). */
        testIdPrefix?: string;
    }>(),
    {
        discount: null,
        promoCode: null,
        shipping: null,
        tax: null,
        taxRateBps: null,
        totalLabel: 'Total',
        note: undefined,
        testIdPrefix: 'price',
    },
);
</script>

<template>
    <dl class="flex flex-col gap-3 text-sm" aria-label="Price breakdown">
        <div class="flex items-center justify-between gap-4">
            <dt class="text-ink-muted">Subtotal</dt>
            <dd class="font-medium text-ink tabular-nums">
                {{ subtotal.formatted }}
            </dd>
        </div>

        <div
            v-if="discount && discount.cents > 0"
            class="flex items-center justify-between gap-4"
        >
            <dt class="flex items-center gap-2 text-success-700">
                Savings
                <Badge v-if="promoCode" tone="success" class="font-mono">
                    {{ promoCode }}
                </Badge>
            </dt>
            <dd class="font-medium text-success-700 tabular-nums">
                −{{ discount.formatted }}
            </dd>
        </div>

        <div class="flex items-center justify-between gap-4">
            <dt class="text-ink-muted">Delivery</dt>
            <dd
                v-if="shipping && shipping.cents === 0"
                class="font-medium text-success-700"
            >
                Free
            </dd>
            <dd v-else-if="shipping" class="font-medium text-ink tabular-nums">
                {{ shipping.formatted }}
            </dd>
            <dd v-else class="text-ink-subtle">At checkout</dd>
        </div>

        <div
            class="mt-1 flex items-baseline justify-between gap-4 border-t border-border pt-4"
        >
            <dt class="flex flex-col gap-1">
                <span class="font-serif text-xl text-ink">{{
                    totalLabel
                }}</span>
                <span v-if="note" class="text-xs text-ink-subtle">{{
                    note
                }}</span>
                <span
                    v-if="tax && tax.cents > 0"
                    class="text-xs text-ink-subtle"
                    data-testid="price-vat"
                >
                    Incl. {{ tax.formatted }} VAT<template v-if="taxRateBps">
                        ({{ formatTaxRate(taxRateBps) }})</template
                    >
                </span>
                <span
                    v-else-if="tax && taxRateBps === 0"
                    class="text-xs text-ink-subtle"
                >
                    No VAT: shipped outside the EU
                </span>
            </dt>
            <dd
                class="text-2xl font-semibold text-ink tabular-nums"
                :data-testid="`${props.testIdPrefix}-total`"
            >
                {{ total.formatted }}
            </dd>
        </div>
    </dl>
</template>
