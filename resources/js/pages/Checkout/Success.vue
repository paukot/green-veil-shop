<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed, onMounted, ref } from 'vue';
import { usePage, usePoll } from '@inertiajs/vue3';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import OrderTrackingStepper from '@/components/storefront/OrderTrackingStepper.vue';
import type { OrderDetailData, OrderTimelineEntry } from '@/types/storefront';
import { index as productsIndex } from '@/routes/products';
import PriceBreakdown from '@/components/storefront/checkout/PriceBreakdown.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Container from '@/components/ui/Container.vue';
import OrderAddress from '@/components/storefront/order/OrderAddress.vue';
import OrderLineItem from '@/components/storefront/order/OrderLineItem.vue';
import { useCart } from '@/composables/useCart';
import {
    CheckIcon,
    ClockIcon,
    FileDownIcon,
    InfoIcon,
    PrinterIcon,
} from '@lucide/vue';
import { formatDateTime } from '@/lib/utils';
import { invoice as invoiceDownload } from '@/routes/orders';

const props = defineProps<{
    order: OrderDetailData;
    timeline: OrderTimelineEntry[];
}>();

const cart = useCart();
const page = usePage();

function handlePrint() {
    window.print();
}

onMounted(() => {
    cart.clearCart();
});

const pollCount = ref(0);
const maxPolls = 10;

const isStripe = computed(() => props.order.paymentOption?.driver === 'stripe');
const isPaid = computed(() => props.order.payment_status === 'paid');
const isPendingPayment = computed(
    () => props.order.payment_status === 'unpaid' && isStripe.value,
);

const { stop } = usePoll(
    2500,
    {
        only: ['order', 'timeline'],
        onFinish: () => {
            pollCount.value++;
            if (
                props.order.payment_status !== 'unpaid' ||
                !isStripe.value ||
                pollCount.value >= maxPolls
            ) {
                stop();
            }
        },
    },
    {
        autoStart: isPendingPayment.value,
    },
);
</script>

<template>
    <SeoHead :title="`Order ${order.number} Confirmed`" noindex />

    <Container
        size="narrow"
        class="flex flex-col gap-8 py-10 lg:gap-10 lg:py-16 print:p-0"
    >
        <header class="flex flex-col items-center gap-4 text-center">
            <span
                :class="[
                    'flex size-16 items-center justify-center rounded-lg',
                    isPaid
                        ? 'bg-sage-tint text-sage'
                        : 'bg-accent-tint text-accent',
                ]"
            >
                <CheckIcon v-if="isPaid" class="size-6" aria-hidden="true" />
                <LoadingSpinner v-else-if="isPendingPayment" size="lg" />
                <ClockIcon v-else class="size-6" aria-hidden="true" />
            </span>

            <!-- Always present, so a status that changes while the page is open is announced. -->
            <div class="flex" role="status" aria-label="Payment status">
                <Badge v-if="isPaid" tone="success"> Payment confirmed </Badge>
                <Badge v-else-if="isPendingPayment" tone="brand">
                    Confirming payment
                </Badge>
                <Badge
                    v-else-if="order.paymentOption?.driver === 'bank_transfer'"
                    tone="warning"
                >
                    Awaiting bank transfer
                </Badge>
                <Badge v-else tone="brand">Pay on delivery</Badge>
            </div>

            <h1 class="font-serif text-4xl tracking-tight text-ink lg:text-5xl">
                Thank you,
                <em class="text-accent not-italic">{{
                    order.customer_name
                }}</em>
            </h1>
            <p class="max-w-prose text-base text-pretty text-ink-muted">
                Keep this page or print it as your receipt.
                <template v-if="page.props.auth?.user">
                    Updates will appear in your account notifications.
                </template>
                <template v-else>
                    Create an account to follow this order's progress.
                </template>
            </p>
        </header>

        <p
            v-if="isPendingPayment"
            class="rounded-lg bg-accent-tint p-4 text-center text-sm text-accent"
            role="status"
        >
            <template v-if="pollCount < maxPolls">
                Waiting for confirmation from the payment processor…
            </template>
            <template v-else>
                Your payment is still being verified. This page will update once
                it completes.
            </template>
        </p>

        <Card padding="lg" class="flex flex-col gap-8">
            <dl
                class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_auto] sm:items-end"
            >
                <div class="flex flex-col gap-1">
                    <dt class="text-xs text-ink-muted">Order number</dt>
                    <dd class="text-2xl font-semibold text-ink tabular-nums">
                        {{ order.number }}
                    </dd>
                </div>
                <div
                    v-if="order.placed_at"
                    class="flex flex-col gap-1 sm:text-right"
                >
                    <dt class="text-xs text-ink-muted">Placed</dt>
                    <dd class="text-sm text-ink tabular-nums">
                        <time :datetime="order.placed_at">{{
                            formatDateTime(order.placed_at)
                        }}</time>
                    </dd>
                </div>
            </dl>

            <OrderTrackingStepper
                class="border-t border-dashed border-border-strong pt-8"
                :status="order.status"
                :payment-status="order.payment_status"
                :timeline="timeline"
            />

            <div
                v-if="order.paymentOption?.instructions"
                class="flex items-start gap-3 rounded-lg bg-surface-elevated p-4"
            >
                <InfoIcon
                    class="mt-1 size-4 shrink-0 text-accent"
                    aria-hidden="true"
                />
                <div class="flex min-w-0 flex-col gap-1 text-sm wrap-anywhere">
                    <h2 class="font-medium text-ink">
                        {{ order.paymentOption.name }} instructions
                    </h2>
                    <p class="whitespace-pre-line text-ink-muted">
                        {{ order.paymentOption.instructions }}
                    </p>
                </div>
            </div>

            <section
                class="flex flex-col gap-4 border-t border-dashed border-border-strong pt-8"
                aria-labelledby="order-items-heading"
            >
                <h2
                    id="order-items-heading"
                    class="font-serif text-2xl tracking-tight text-ink"
                >
                    Your order
                </h2>
                <ul
                    class="flex flex-col divide-y divide-border border-b border-border"
                >
                    <OrderLineItem
                        v-for="item in order.items"
                        :key="item.id"
                        :item="item"
                    />
                </ul>
                <PriceBreakdown
                    :subtotal="order.subtotal"
                    :discount="order.discount"
                    :shipping="order.shipping"
                    :total="order.total"
                    :tax="order.tax"
                    :tax-rate-bps="order.tax_rate_bps"
                    :total-label="isPaid ? 'Total paid' : 'Total due'"
                    :note="order.deliveryOption?.name"
                />
            </section>

            <section
                class="grid grid-cols-1 gap-6 border-t border-dashed border-border-strong pt-8 text-sm sm:grid-cols-2"
                aria-label="Shipping and payment details"
            >
                <div class="flex flex-col gap-2">
                    <h3 class="text-xs text-ink-muted">Shipping to</h3>
                    <OrderAddress
                        :name="order.customer_name"
                        :address="order.shipping_address"
                    />
                </div>
                <div class="flex flex-col gap-2">
                    <h3 class="text-xs text-ink-muted">Payment & delivery</h3>
                    <p class="flex flex-col gap-1 text-ink-muted">
                        <span class="font-medium text-ink">
                            {{ order.paymentOption?.name ?? 'Direct payment' }}
                        </span>
                        <span>
                            {{
                                order.deliveryOption?.name ??
                                'Standard delivery'
                            }}
                            <template
                                v-if="order.deliveryOption?.delivery_label"
                            >
                                ·
                                {{ order.deliveryOption.delivery_label }}
                            </template>
                        </span>
                    </p>
                </div>
            </section>
        </Card>

        <div
            class="flex flex-col-reverse justify-center gap-3 sm:flex-row print:hidden"
        >
            <Button variant="outline" @click="handlePrint">
                <template #icon>
                    <PrinterIcon class="size-4" aria-hidden="true" />
                </template>
                Print receipt
            </Button>
            <Button
                v-if="order.invoice_number"
                as="a"
                variant="outline"
                :href="invoiceDownload.url(order.public_id)"
            >
                <template #icon>
                    <FileDownIcon class="size-4" aria-hidden="true" />
                </template>
                Download invoice
            </Button>
            <Button :href="productsIndex.url()">Continue shopping</Button>
        </div>
    </Container>
</template>
