<script setup lang="ts">
import { CheckIcon, TruckIcon } from '@lucide/vue';
import { computed } from 'vue';
import { useCart } from '@/composables/useCart';
import type { Money } from '@/types/storefront';

const props = defineProps<{
    /** The order value that ships free. */
    threshold: Money;
}>();

const cart = useCart();
const progress = computed(() => cart.freeShippingProgress(props.threshold));
const qualifies = computed(() =>
    cart.qualifiesForFreeShipping(props.threshold),
);
const amountRemaining = computed(() =>
    cart.amountUntilFreeShipping(props.threshold),
);
</script>

<template>
    <div class="flex flex-col gap-3">
        <p class="flex items-center gap-2 text-sm text-ink">
            <CheckIcon
                v-if="qualifies"
                class="size-4 text-success-700"
                aria-hidden="true"
            />
            <TruckIcon
                v-else
                class="size-4 text-ink-subtle"
                aria-hidden="true"
            />
            <span v-if="qualifies" class="font-medium text-success-700">
                Free delivery unlocked
            </span>
            <span v-else>
                Add
                <span class="font-semibold">{{
                    amountRemaining.formatted
                }}</span>
                for free delivery
            </span>
        </p>
        <div
            class="h-1 w-full overflow-hidden rounded-full bg-surface-sunken"
            role="progressbar"
            :aria-valuenow="progress"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuetext="
                qualifies
                    ? 'Free delivery unlocked'
                    : `${amountRemaining.formatted} to go for free delivery`
            "
            aria-label="Progress to free delivery"
        >
            <div
                class="h-full rounded-full bg-rose-700 transition-[width] duration-500 ease-out"
                :style="{ width: `${progress}%` }"
            />
        </div>
    </div>
</template>
