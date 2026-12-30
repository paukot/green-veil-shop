<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';

import { Link } from '@inertiajs/vue3';
import { formatDate } from '@/lib/utils';
import ProductThumbnail from '@/components/storefront/ProductThumbnail.vue';
import Pagination from '@/components/storefront/Pagination.vue';
import OrderStatusBadge from '@/components/storefront/OrderStatusBadge.vue';
import PaymentStatusBadge from '@/components/storefront/PaymentStatusBadge.vue';
import OrderCardSkeleton from '@/components/storefront/skeletons/OrderCardSkeleton.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import type { AccountOrdersPageProps } from '@/types/storefront';
import { show as ordersShow } from '@/actions/App/Http/Controllers/OrderController';
import { index as productsIndex } from '@/routes/products';
import { ChevronRightIcon, FileTextIcon } from '@lucide/vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PageHeader from '@/components/ui/PageHeader.vue';

defineProps<AccountOrdersPageProps>();

const { isLoading } = usePageLoading();

/** Shared by the column titles and every row, so they line up. */
const LEDGER_COLUMNS =
    '@3xl:grid-cols-[3.5rem_minmax(0,1fr)_16rem_6rem_5rem] @3xl:gap-x-4';
</script>

<template>
    <SeoHead title="Order History" noindex />

    <section class="flex flex-col gap-6" aria-labelledby="orders-heading">
        <PageHeader
            title="Orders"
            heading-id="orders-heading"
            :description="
                orders.meta.total > 0
                    ? `${orders.meta.total} ${orders.meta.total === 1 ? 'order' : 'orders'}, newest first.`
                    : undefined
            "
        />

        <OrderCardSkeleton v-if="isLoading" :count="orders.data.length || 3" />

        <EmptyState
            v-else-if="orders.data.length === 0"
            title="No orders yet"
            description="When you place an order it will appear here, with tracking and receipts."
        >
            <template #icon>
                <FileTextIcon aria-hidden="true" />
            </template>
            <template #actions>
                <Button :href="productsIndex.url()"> Start shopping </Button>
            </template>
        </EmptyState>

        <div v-else class="flex flex-col gap-4">
            <!-- A ledger laid out with grid, not a table, so each order stays an article in a list. -->
            <Card padding="none" class="@container overflow-hidden">
                <div
                    :class="[
                        'hidden border-b border-border px-6 py-3 text-xs text-ink-muted @3xl:grid',
                        LEDGER_COLUMNS,
                    ]"
                    aria-hidden="true"
                >
                    <span class="col-span-2">Order</span>
                    <span>Status</span>
                    <span class="text-right">Total</span>
                </div>
                <ul class="divide-y divide-border" aria-label="Orders">
                    <li v-for="order in orders.data" :key="order.public_id">
                        <article
                            :aria-labelledby="`order-${order.public_id}-number`"
                            :class="[
                                'relative grid grid-cols-[3.5rem_minmax(0,1fr)_auto] items-start gap-x-4 gap-y-3 p-4 transition-colors hover:bg-surface-elevated/50 @3xl:items-center @3xl:px-6',
                                LEDGER_COLUMNS,
                            ]"
                        >
                            <ProductThumbnail
                                :image="order.first_item_image"
                                class="row-span-3 w-14 @3xl:row-span-1"
                            />

                            <div class="flex min-w-0 flex-col gap-1">
                                <p
                                    :id="`order-${order.public_id}-number`"
                                    class="text-sm font-semibold whitespace-nowrap text-ink tabular-nums @xs:text-base"
                                >
                                    {{ order.number }}
                                </p>
                                <p
                                    class="flex flex-wrap gap-x-3 text-sm text-ink-muted"
                                >
                                    <time
                                        v-if="order.placed_at"
                                        :datetime="order.placed_at"
                                        >{{ formatDate(order.placed_at) }}</time
                                    >
                                    <span>
                                        {{ order.items_count }}
                                        {{
                                            order.items_count === 1
                                                ? 'item'
                                                : 'items'
                                        }}
                                    </span>
                                    <span v-if="order.delivery_name">{{
                                        order.delivery_name
                                    }}</span>
                                </p>
                            </div>

                            <div
                                class="col-span-2 col-start-2 row-start-2 flex flex-wrap items-center gap-2 @3xl:col-span-1 @3xl:col-start-3 @3xl:row-start-1"
                            >
                                <OrderStatusBadge :status="order.status" />
                                <PaymentStatusBadge
                                    :status="order.payment_status"
                                />
                            </div>

                            <p
                                class="text-right text-sm font-semibold text-ink tabular-nums @xs:text-base"
                            >
                                {{ order.total.formatted }}
                            </p>

                            <!-- The link's hit area covers the whole row. -->
                            <Link
                                :href="ordersShow.url(order.public_id)"
                                prefetch
                                class="col-start-2 flex items-center gap-1 text-sm font-medium text-accent underline-offset-4 after:absolute after:inset-0 hover:underline @3xl:col-start-5 @3xl:justify-self-end"
                            >
                                Details<span class="sr-only">
                                    of order {{ order.number }}</span
                                >
                                <ChevronRightIcon
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </Link>
                        </article>
                    </li>
                </ul>
            </Card>

            <Pagination
                :links="orders.meta.links"
                :only="['orders']"
                class="pt-4"
            />
        </div>
    </section>
</template>
