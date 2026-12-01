<script setup lang="ts">
import { computed } from 'vue';
import { formatDateTime } from '@/lib/utils';
import type { OrderRefundData, OrderTimelineEntry } from '@/types/storefront';

const props = defineProps<{
    timeline: OrderTimelineEntry[];
    refunds: OrderRefundData[];
}>();

type HistoryRow = { key: string; title: string; at: string };

/** Status changes and refunds in one list, newest first. */
const rows = computed<HistoryRow[]>(() =>
    [
        ...props.timeline.map((entry) => ({
            key: `t${entry.id}`,
            title: entry.headline,
            at: entry.occurred_at,
        })),
        ...props.refunds
            .filter((refund) => refund.created_at)
            .map((refund) => ({
                key: `r${refund.id}`,
                title: `Refund of ${refund.amount.formatted} issued`,
                at: refund.created_at as string,
            })),
    ].sort((a, b) => b.at.localeCompare(a.at)),
);
</script>

<template>
    <section
        v-if="rows.length > 0"
        class="flex flex-col gap-4 rounded-2xl border border-border p-6"
        aria-labelledby="order-history-heading"
    >
        <h3 id="order-history-heading" class="font-serif text-xl text-ink">
            History
        </h3>
        <ol class="flex flex-col gap-3 border-l border-border pl-5">
            <li
                v-for="row in rows"
                :key="row.key"
                class="relative flex flex-col gap-0.5"
            >
                <span
                    class="absolute top-1.5 -left-[1.6rem] size-2.5 rounded-full bg-rose-700"
                    aria-hidden="true"
                />
                <span class="text-sm font-medium text-ink">{{
                    row.title
                }}</span>
                <time
                    :datetime="row.at"
                    class="text-xs text-ink-subtle tabular-nums"
                    >{{ formatDateTime(row.at) }}</time
                >
            </li>
        </ol>
    </section>
</template>
