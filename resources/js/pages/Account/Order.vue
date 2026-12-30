<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed, ref } from 'vue';
import { useTimedFlag } from '@/composables/useTimedFlag';
import { Link } from '@inertiajs/vue3';
import OrderStatusBadge from '@/components/storefront/OrderStatusBadge.vue';
import PaymentStatusBadge from '@/components/storefront/PaymentStatusBadge.vue';
import OrderTrackingStepper from '@/components/storefront/OrderTrackingStepper.vue';
import OrderHistory from '@/components/storefront/OrderHistory.vue';
import { useCart } from '@/composables/useCart';
import OrderAddress from '@/components/storefront/order/OrderAddress.vue';
import OrderLineItem from '@/components/storefront/order/OrderLineItem.vue';
import { formatDateTime } from '@/lib/utils';
import type {
    AccountOrderDetailProps,
    OrderItemData,
} from '@/types/storefront';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/OrderController';
import { retry as checkoutRetry } from '@/actions/App/Http/Controllers/CheckoutResultController';
import { invoice as invoiceDownload } from '@/routes/orders';
import {
    CheckIcon,
    ChevronLeftIcon,
    InfoIcon,
    FileDownIcon,
    PrinterIcon,
    RefreshCwIcon,
    XIcon,
} from '@lucide/vue';
import PriceBreakdown from '@/components/storefront/checkout/PriceBreakdown.vue';
import ReviewForm from '@/components/storefront/reviews/ReviewForm.vue';
import Badge from '@/components/ui/Badge.vue';
import Modal from '@/components/ui/Modal.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import IconButton from '@/components/ui/IconButton.vue';

const props = defineProps<AccountOrderDetailProps>();
const cart = useCart();
const {
    isOn: reorderSuccessMessage,
    trigger: flashReorderSuccess,
    reset: dismissReorderSuccess,
} = useTimedFlag(4000);

/** The line being reviewed in the modal. */
const reviewingItem = ref<OrderItemData | null>(null);

function reviewStateOf(item: OrderItemData) {
    return item.product_id ? props.reviewStates[item.product_id] : undefined;
}

const isUnpaid = computed(
    () =>
        props.order.payment_status === 'unpaid' &&
        props.order.status !== 'cancelled',
);

const items = computed(() => props.order.items ?? []);
const deliveryOption = computed(() => props.order.deliveryOption);
const paymentOption = computed(() => props.order.paymentOption);
const isStripe = computed(() => paymentOption.value?.driver === 'stripe');

function handleReorder() {
    let addedCount = 0;
    for (const item of items.value) {
        if (item.product_id && item.product_variant_id) {
            // Built from the order snapshot; the next bag sync re-prices it and drops it
            // if the variant can no longer be bought.
            cart.addItem(
                {
                    variant_id: item.product_variant_id,
                    product_id: item.product_id,
                    name: item.product_name,
                    variant_name: item.variant_name ?? '',
                    slug: item.product_slug || '',
                    sku: item.sku ?? '',
                    image: item.product_image,
                    price: item.unit_price,
                    track_inventory: false,
                    available_quantity: null,
                    is_in_stock: true,
                },
                item.quantity,
            );
            addedCount++;
        }
    }
    if (addedCount > 0) {
        flashReorderSuccess();
        cart.openMiniBag();
    }
}

function handlePrint() {
    window.print();
}
</script>

<template>
    <SeoHead :title="`Order ${order.number}`" noindex />

    <div class="flex flex-col gap-4">
        <Button
            :href="ordersIndex.url()"
            variant="link"
            class="self-start print:hidden"
        >
            <template #icon>
                <ChevronLeftIcon class="size-4" aria-hidden="true" />
            </template>
            All orders
        </Button>

        <div
            v-if="reorderSuccessMessage"
            class="flex items-center gap-3 rounded-2xl bg-sage-tint p-4 text-sm text-sage print:hidden"
            role="status"
        >
            <CheckIcon class="size-4 shrink-0" aria-hidden="true" />
            <p class="flex-1 font-medium">
                Items from this order were added to your bag.
            </p>
            <IconButton
                label="Dismiss reorder message"
                size="sm"
                class="text-sage hover:bg-sage-tint"
                @click="dismissReorderSuccess"
            >
                <XIcon class="size-4" aria-hidden="true" />
            </IconButton>
        </div>

        <Card
            padding="lg"
            class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="font-serif text-3xl tracking-tight text-ink lg:text-4xl"
                    >
                        Order
                        <span class="font-sans text-[0.8em] tabular-nums">{{
                            order.number
                        }}</span>
                    </h1>
                    <OrderStatusBadge :status="order.status" />
                    <PaymentStatusBadge :status="order.payment_status" />
                </div>
                <p
                    class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-muted tabular-nums"
                >
                    <span v-if="order.placed_at">
                        Placed
                        <time :datetime="order.placed_at">{{
                            formatDateTime(order.placed_at)
                        }}</time>
                    </span>
                    <span v-if="order.paid_at">
                        Paid
                        <time :datetime="order.paid_at">{{
                            formatDateTime(order.paid_at)
                        }}</time>
                    </span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2 print:hidden">
                <Link
                    v-if="isUnpaid && isStripe"
                    :href="checkoutRetry.url(order.public_id)"
                    method="post"
                    as="button"
                    class="inline-flex h-10 items-center rounded-lg bg-accent px-5 text-sm font-semibold text-on-accent transition-colors hover:bg-accent-hover"
                >
                    Complete payment
                </Link>
                <Button
                    variant="outline"
                    class="h-10"
                    size="sm"
                    @click="handlePrint"
                >
                    <template #icon>
                        <PrinterIcon class="size-4" aria-hidden="true" />
                    </template>
                    Print
                </Button>
                <Button
                    v-if="order.invoice_number"
                    as="a"
                    :href="invoiceDownload.url(order.public_id)"
                    variant="outline"
                    class="h-10"
                    size="sm"
                >
                    <template #icon>
                        <FileDownIcon class="size-4" aria-hidden="true" />
                    </template>
                    Invoice
                    <span class="sr-only"
                        >{{ order.invoice_number }} (PDF)</span
                    >
                </Button>
                <Button
                    v-if="order.status !== 'cancelled' && items.length > 0"
                    variant="outline"
                    class="h-10"
                    size="sm"
                    @click="handleReorder"
                >
                    <template #icon>
                        <RefreshCwIcon class="size-4" aria-hidden="true" />
                    </template>
                    Reorder
                </Button>
            </div>
        </Card>

        <Card padding="lg">
            <OrderTrackingStepper
                :status="order.status"
                :payment-status="order.payment_status"
                :timeline="timeline"
            />
        </Card>

        <div
            v-if="isUnpaid && paymentOption?.instructions"
            class="flex items-start gap-3 rounded-2xl border border-border-hover bg-accent-tint p-6"
            role="note"
            aria-labelledby="order-payment-instructions-heading"
        >
            <InfoIcon
                class="mt-1 size-4 shrink-0 text-accent"
                aria-hidden="true"
            />
            <div class="flex min-w-0 flex-col gap-1 text-sm wrap-anywhere">
                <h2
                    id="order-payment-instructions-heading"
                    class="font-serif text-xl text-ink"
                >
                    How to pay: {{ paymentOption.name }}
                </h2>
                <p class="whitespace-pre-line text-ink-muted">
                    {{ paymentOption.instructions }}
                </p>
            </div>
        </div>

        <Card
            padding="lg"
            as="section"
            class="flex flex-col gap-6"
            aria-labelledby="order-items-heading"
        >
            <h2
                id="order-items-heading"
                class="flex items-baseline gap-3 font-serif text-2xl tracking-tight text-ink"
            >
                Items
                <span class="font-sans text-sm text-ink-muted tabular-nums">{{
                    items.length
                }}</span>
            </h2>
            <ul class="flex flex-col divide-y divide-border">
                <OrderLineItem
                    v-for="item in items"
                    :key="item.id"
                    :item="item"
                    show-sku
                    class="first:pt-0"
                >
                    <Button
                        v-if="reviewStateOf(item) === 'can_review'"
                        variant="outline"
                        size="sm"
                        class="print:hidden"
                        @click="reviewingItem = item"
                    >
                        Write a review
                        <span class="sr-only">of {{ item.product_name }}</span>
                    </Button>
                    <Badge
                        v-else-if="reviewStateOf(item) === 'pending'"
                        tone="warning"
                    >
                        Review awaiting moderation
                    </Badge>
                    <Badge
                        v-else-if="reviewStateOf(item) === 'approved'"
                        tone="success"
                    >
                        Reviewed
                    </Badge>
                </OrderLineItem>
            </ul>
            <div
                class="border-t border-dashed border-border-strong pt-6 sm:ml-auto sm:w-80"
            >
                <PriceBreakdown
                    :subtotal="order.subtotal"
                    :discount="order.discount"
                    :shipping="order.shipping"
                    :total="order.total"
                    :tax="order.tax"
                    :tax-rate-bps="order.tax_rate_bps"
                />
            </div>
        </Card>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Card
                as="section"
                padding="lg"
                class="flex flex-col gap-3"
                aria-labelledby="order-delivery-heading"
            >
                <h2
                    id="order-delivery-heading"
                    class="font-serif text-2xl tracking-tight text-ink"
                >
                    Delivery
                </h2>
                <OrderAddress
                    class="text-sm"
                    :name="order.customer_name"
                    :address="order.shipping_address"
                    :phone="order.customer_phone"
                />
                <p
                    v-if="deliveryOption"
                    class="border-t border-border pt-3 text-sm text-ink-muted"
                >
                    {{ deliveryOption.name }}
                    <template v-if="deliveryOption.delivery_label">
                        · {{ deliveryOption.delivery_label }}
                    </template>
                </p>
            </Card>

            <Card
                as="section"
                padding="lg"
                class="flex flex-col gap-3"
                aria-labelledby="order-payment-heading"
            >
                <h2
                    id="order-payment-heading"
                    class="font-serif text-2xl tracking-tight text-ink"
                >
                    Payment
                </h2>
                <p class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-medium text-ink">
                        {{ paymentOption?.name ?? 'Standard payment' }}
                    </span>
                    <PaymentStatusBadge
                        :status="order.payment_status"
                        :show-prefix="false"
                    />
                </p>
                <div
                    v-if="order.notes"
                    class="flex flex-col gap-1 border-t border-border pt-3 text-sm"
                >
                    <span class="font-medium text-ink">Order notes</span>
                    <p class="text-ink-muted italic">“{{ order.notes }}”</p>
                </div>
            </Card>
        </div>

        <OrderHistory
            :order-public-id="order.public_id"
            :timeline="timeline"
            :refunds="refunds"
        />

        <Modal
            :open="reviewingItem !== null"
            :title="`Review ${reviewingItem?.product_name ?? ''}`"
            description="Your review is checked by our team before it appears on the product page."
            @close="reviewingItem = null"
        >
            <ReviewForm
                v-if="reviewingItem?.product_slug"
                :product-slug="reviewingItem.product_slug"
                :product-name="reviewingItem.product_name"
                @submitted="reviewingItem = null"
                @cancel="reviewingItem = null"
            />
        </Modal>
    </div>
</template>
