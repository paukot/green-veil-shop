<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { BellIcon } from '@lucide/vue';
import AccountLayout from '@/layouts/AccountLayout.vue';
import Pagination from '@/components/storefront/Pagination.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import { cn, formatDateTime } from '@/lib/utils';
import type { AccountNotificationsPageProps } from '@/types/storefront';
import { read, readAll } from '@/routes/account/notifications';
import { index as ordersIndex } from '@/routes/account/orders';

defineOptions({ layout: AccountLayout });

const props = defineProps<AccountNotificationsPageProps>();

const hasUnread = computed(() =>
    props.inbox.data.some((notification) => !notification.read),
);
</script>

<template>
    <Head title="Notifications" />

    <section
        class="flex flex-col gap-6"
        aria-labelledby="notifications-heading"
    >
        <div class="flex flex-wrap items-baseline justify-between gap-4">
            <h2 id="notifications-heading" class="font-serif text-3xl text-ink">
                Notifications
            </h2>
            <Link
                v-if="hasUnread"
                :href="readAll.url()"
                method="post"
                as="button"
                preserve-scroll
                class="text-sm font-medium text-rose-800 underline-offset-4 hover:underline"
            >
                Mark all as read
            </Link>
        </div>

        <EmptyState
            v-if="inbox.data.length === 0"
            title="Nothing new yet"
            description="Updates about your orders, such as payment, dispatch and refunds, will appear here."
        >
            <template #icon>
                <BellIcon aria-hidden="true" />
            </template>
            <template #actions>
                <Button :href="ordersIndex.url()" variant="outline">
                    View orders
                </Button>
            </template>
        </EmptyState>

        <ul
            v-else
            class="flex flex-col divide-y divide-border rounded-2xl border border-border"
            aria-label="Notifications"
        >
            <li
                v-for="notification in inbox.data"
                :key="notification.id"
                :data-notification-id="notification.id"
            >
                <Link
                    :href="read.url(notification.id)"
                    method="post"
                    as="button"
                    :class="
                        cn(
                            'flex w-full items-start gap-4 p-5 text-left transition-colors hover:bg-surface-sunken',
                            !notification.read && 'bg-rose-50/60',
                        )
                    "
                >
                    <span
                        :class="
                            cn(
                                'mt-1.5 size-2.5 shrink-0 rounded-full',
                                notification.read
                                    ? 'bg-transparent'
                                    : 'bg-rose-700',
                            )
                        "
                        aria-hidden="true"
                    />
                    <span class="flex min-w-0 flex-1 flex-col gap-1">
                        <span class="flex flex-wrap items-baseline gap-x-3">
                            <span class="font-medium text-ink">
                                {{ notification.title }}
                                <span v-if="!notification.read" class="sr-only">
                                    (unread)
                                </span>
                            </span>
                            <span
                                v-if="notification.order_number"
                                class="text-xs text-ink-subtle"
                            >
                                {{ notification.order_number }}
                            </span>
                        </span>
                        <span class="text-sm text-ink-muted">
                            {{ notification.body }}
                        </span>
                        <time
                            v-if="notification.created_at"
                            :datetime="notification.created_at"
                            class="text-xs text-ink-subtle tabular-nums"
                        >
                            {{ formatDateTime(notification.created_at) }}
                        </time>
                    </span>
                </Link>
            </li>
        </ul>

        <Pagination
            v-if="inbox.last_page > 1"
            :links="inbox.links"
            :only="['inbox']"
        />
    </section>
</template>
