<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import OrderStatusBadge from '@/components/storefront/OrderStatusBadge.vue';
import PaymentStatusBadge from '@/components/storefront/PaymentStatusBadge.vue';
import OrderTrackingStepper from '@/components/storefront/OrderTrackingStepper.vue';
import OrderHistory from '@/components/storefront/OrderHistory.vue';
import { useCart } from '@/composables/useCart';
import {
    formatDateTime,
    resolveStorageUrl,
    showPlaceholderOnError,
} from '@/lib/utils';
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
const reorderSuccessMessage = ref(false);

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

let reorderTimer: ReturnType<typeof setTimeout> | null = null;
onUnmounted(() => {
    if (reorderTimer) clearTimeout(reorderTimer);
});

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
        reorderSuccessMessage.value = true;
        cart.openDrawer();
        if (reorderTimer) clearTimeout(reorderTimer);
        reorderTimer = setTimeout(() => {
            reorderSuccessMessage.value = false;
        }, 4000);
    }
}

function handlePrint() {
    window.print();
}
</script>

<template>
    <SeoHead :title="`Order ${order.number}`" noindex />

    <div class="flex flex-col gap-6">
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
            class="flex items-center gap-3 rounded-2xl bg-success-50 p-4 text-sm text-success-700 print:hidden"
            role="status"
        >
            <CheckIcon class="size-4 shrink-0" aria-hidden="true" />
            <p class="flex-1 font-medium">
                Items from this order were added to your bag.
            </p>
            <IconButton
                label="Dismiss reorder message"
                size="sm"
                class="text-success-700 hover:bg-success-100"
                @click="reorderSuccessMessage = false"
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
                    <h2 class="font-serif text-3xl text-ink">
                        Order {{ order.number }}
                    </h2>
                    <OrderStatusBadge :status="order.status" />
                    <PaymentStatusBadge :status="order.payment_status" />
                </div>
                <p
                    class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted"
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
                <Button variant="outline" size="sm" @click="handlePrint">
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
                    size="sm"
                    @click="handleReorder"
                >
                    <template #icon>
                        <RefreshCwIcon class="size-4" aria-hidden="true" />
                    </template>
                    Reorder
                </Button>
                <Link
                    v-if="isUnpaid && isStripe"
                    :href="checkoutRetry.url(order.public_id)"
                    method="post"
                    as="button"
                    class="inline-flex h-8 items-center rounded-full bg-rose-900 px-4 text-xs font-semibold tracking-wider text-cream-50 uppercase transition-colors hover:bg-rose-800"
                >
                    Complete payment
                </Link>
            </div>
        </Card>

        <OrderTrackingStepper
            :status="order.status"
            :payment-status="order.payment_status"
            :timeline="timeline"
        />

        <div
            v-if="isUnpaid && paymentOption?.instructions"
            class="flex items-start gap-3 rounded-2xl border border-warning-200 bg-warning-50 p-6"
            role="note"
            aria-labelledby="order-payment-instructions-heading"
        >
            <InfoIcon
                class="mt-1 size-4 shrink-0 text-warning-700"
                aria-hidden="true"
            />
            <div class="flex flex-col gap-1 text-sm">
                <h3
                    id="order-payment-instructions-heading"
                    class="font-medium text-warning-800"
                >
                    How to pay: {{ paymentOption.name }}
                </h3>
                <p class="whitespace-pre-line text-warning-700">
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
            <h3 id="order-items-heading" class="font-serif text-2xl text-ink">
                Items
                <span class="font-sans text-sm text-ink-subtle">{{
                    items.length
                }}</span>
            </h3>
            <ul
                class="flex flex-col divide-y divide-border"
                aria-labelledby="order-items-heading"
            >
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="flex items-center gap-4 py-4 first:pt-0"
                >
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
                            {{ item.quantity }} ×
                            {{ item.unit_price.formatted }}
                            <template v-if="item.sku"
                                >· {{ item.sku }}</template
                            >
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-2">
                        <p class="text-sm font-semibold text-ink tabular-nums">
                            {{ item.line_total.formatted }}
                        </p>
                        <Button
                            v-if="reviewStateOf(item) === 'can_review'"
                            variant="outline"
                            size="sm"
                            class="print:hidden"
                            @click="reviewingItem = item"
                        >
                            Write a review
                            <span class="sr-only"
                                >of {{ item.product_name }}</span
                            >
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
                    </div>
                </li>
            </ul>
            <div class="border-t border-border pt-6 sm:ml-auto sm:w-80">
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

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <Card
                as="section"
                class="flex flex-col gap-3"
                aria-labelledby="order-delivery-heading"
            >
                <h3
                    id="order-delivery-heading"
                    class="text-xs font-semibold tracking-wider text-ink-subtle uppercase"
                >
                    Delivery
                </h3>
                <address
                    class="flex flex-col gap-1 text-sm text-ink-muted not-italic"
                >
                    <span class="font-medium text-ink">{{
                        order.customer_name
                    }}</span>
                    <span>{{ order.shipping_address.line1 }}</span>
                    <span v-if="order.shipping_address.line2">
                        {{ order.shipping_address.line2 }}
                    </span>
                    <span>
                        {{ order.shipping_address.city }},
                        {{ order.shipping_address.postal_code }}
                    </span>
                    <span>{{ order.shipping_address.country }}</span>
                    <span v-if="order.customer_phone">{{
                        order.customer_phone
                    }}</span>
                </address>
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
                class="flex flex-col gap-3"
                aria-labelledby="order-payment-heading"
            >
                <h3
                    id="order-payment-heading"
                    class="text-xs font-semibold tracking-wider text-ink-subtle uppercase"
                >
                    Payment
                </h3>
                <p class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-medium text-ink">
                        {{ paymentOption?.name ?? 'Standard payment' }}
                    </span>
                    <PaymentStatusBadge :status="order.payment_status" />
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
