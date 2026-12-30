<script setup lang="ts">
import { computed } from 'vue';
import { CheckIcon } from '@lucide/vue';
import Badge from '@/components/ui/Badge.vue';
import { formatDate } from '@/lib/utils';
import type { OrderTimelineEntry } from '@/types/storefront';

const props = defineProps<{
    status: string;
    paymentStatus: string;
    /** The order's recorded history, oldest first. Steps are ticked from it, not guessed. */
    timeline: OrderTimelineEntry[];
}>();

type Step = {
    id: string;
    title: string;
    date?: string | null;
    isCompleted: boolean;
    isCurrent: boolean;
};

const CAPTURED = ['paid', 'partially_refunded', 'refunded'];
const PREPARING = ['processing', 'shipped', 'delivered'];

/** When the order first matched the condition, or null if it never did. */
function reachedAt(matches: (entry: OrderTimelineEntry) => boolean) {
    return props.timeline.find(matches)?.occurred_at ?? null;
}

const isCancelled = computed(() => props.status === 'cancelled');
const isRefunded = computed(() => props.status === 'refunded');
const moneyWasReturned = computed(() =>
    ['refunded', 'partially_refunded'].includes(props.paymentStatus),
);

const steps = computed<Step[]>(() => {
    const paidAt = reachedAt((e) => CAPTURED.includes(e.payment_status));
    const preparingAt = reachedAt((e) => PREPARING.includes(e.status));
    const shippedAt = reachedAt((e) =>
        ['shipped', 'delivered'].includes(e.status),
    );
    const deliveredAt = reachedAt((e) => e.status === 'delivered');

    // Cash on delivery is confirmed without payment, so preparing also completes this step.
    const confirmedAt = paidAt ?? preparingAt;

    const reached = [
        true,
        confirmedAt !== null,
        preparingAt !== null,
        shippedAt !== null,
        deliveredAt !== null,
    ];
    const currentIndex = reached.lastIndexOf(true) + 1;

    const definitions: Omit<Step, 'isCompleted' | 'isCurrent'>[] = [
        {
            id: 'placed',
            title: 'Order placed',
            date: props.timeline[0]?.occurred_at,
        },
        {
            id: 'confirmed',
            title: paidAt
                ? 'Payment confirmed'
                : confirmedAt
                  ? 'Order confirmed'
                  : 'Awaiting payment',
            date: confirmedAt,
        },
        { id: 'preparing', title: 'Being prepared', date: preparingAt },
        { id: 'shipped', title: 'Dispatched', date: shippedAt },
        { id: 'delivered', title: 'Delivered', date: deliveredAt },
    ];

    return definitions.map((step, index) => ({
        ...step,
        isCompleted: reached[index] ?? false,
        isCurrent:
            index === currentIndex && !isCancelled.value && !isRefunded.value,
    }));
});
</script>

<template>
    <section
        class="flex flex-col gap-6"
        aria-labelledby="order-progress-heading"
    >
        <div class="flex items-center justify-between gap-4">
            <h2
                id="order-progress-heading"
                class="font-serif text-2xl tracking-tight text-ink"
            >
                Order progress
            </h2>
            <Badge v-if="isCancelled" tone="danger">Cancelled</Badge>
            <Badge v-else-if="isRefunded" tone="neutral">Refunded</Badge>
        </div>

        <p
            v-if="isCancelled"
            class="rounded-lg bg-critical-tint p-4 text-sm text-critical"
        >
            This order was cancelled and won't be dispatched.
            <template v-if="moneyWasReturned">
                The payment has been refunded to the original payment method.
            </template>
            <template v-else>Nothing was charged.</template>
        </p>

        <p
            v-else-if="isRefunded"
            class="rounded-lg bg-surface-elevated p-4 text-sm text-ink-muted"
        >
            This order was refunded in full to the original payment method.
        </p>

        <ol
            v-if="!isCancelled"
            aria-label="Order steps"
            class="grid grid-cols-1 gap-6 sm:grid-cols-5 sm:gap-2"
        >
            <li
                v-for="(step, idx) in steps"
                :key="step.id"
                class="relative flex items-start gap-4 sm:flex-col sm:items-center sm:gap-3 sm:text-center"
                :aria-current="step.isCurrent ? 'step' : undefined"
            >
                <div
                    v-if="idx < steps.length - 1"
                    :class="[
                        'absolute top-8 left-4 h-[calc(100%-0.5rem)] w-px sm:top-4 sm:left-1/2 sm:h-px sm:w-full',
                        steps[idx + 1]?.isCompleted
                            ? 'bg-sage'
                            : 'bg-border-strong',
                    ]"
                    aria-hidden="true"
                />
                <span
                    :class="[
                        'relative flex size-8 shrink-0 items-center justify-center rounded-lg text-xs font-semibold',
                        step.isCompleted
                            ? 'bg-sage text-on-accent'
                            : step.isCurrent
                              ? 'border-2 border-sage bg-surface-raised text-sage'
                              : 'border border-border-strong bg-surface-elevated text-ink-muted',
                    ]"
                >
                    <CheckIcon
                        v-if="step.isCompleted"
                        class="size-4"
                        aria-hidden="true"
                    />
                    <span v-else>{{ idx + 1 }}</span>
                </span>
                <div class="flex min-w-0 flex-col gap-1">
                    <p
                        :class="[
                            'text-sm font-medium',
                            step.isCompleted || step.isCurrent
                                ? 'text-ink'
                                : 'text-ink-muted',
                        ]"
                    >
                        {{ step.title }}
                        <span class="sr-only">
                            {{ step.isCompleted ? '(completed)' : '(not yet)' }}
                        </span>
                    </p>
                    <p
                        v-if="step.date && step.isCompleted"
                        class="text-xs text-sage tabular-nums"
                    >
                        <time :datetime="step.date">{{
                            formatDate(step.date)
                        }}</time>
                    </p>
                </div>
            </li>
        </ol>
    </section>
</template>
