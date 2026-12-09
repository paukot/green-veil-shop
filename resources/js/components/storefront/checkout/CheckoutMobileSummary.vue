<script setup lang="ts">
import { ref } from 'vue';
import { ChevronDownIcon, ShoppingBagIcon } from '@lucide/vue';
import Card from '@/components/ui/Card.vue';
import { cn } from '@/lib/utils';
import type { Money } from '@/types/storefront';

defineProps<{
    total: Money;
}>();

const isOpen = ref(false);
</script>

<template>
    <!-- Small screens: the order summary folds away above the form. -->
    <Card padding="none" class="overflow-hidden lg:hidden">
        <button
            type="button"
            class="flex h-16 w-full items-center justify-between gap-4 px-4"
            aria-controls="checkout-mobile-summary-panel"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            <span class="flex items-center gap-3 text-sm font-medium text-ink">
                <ShoppingBagIcon
                    class="size-4 text-rose-700"
                    aria-hidden="true"
                />
                <span class="sr-only">Order summary</span>
                <span aria-hidden="true">
                    {{ isOpen ? 'Hide' : 'Show' }} order summary
                </span>
                <ChevronDownIcon
                    :class="
                        cn(
                            'size-4 text-ink-subtle transition-transform',
                            isOpen && 'rotate-180',
                        )
                    "
                    aria-hidden="true"
                />
            </span>
            <span
                class="text-base font-semibold text-ink tabular-nums"
                aria-hidden="true"
            >
                {{ total.formatted }}
            </span>
        </button>
        <div
            v-show="isOpen"
            id="checkout-mobile-summary-panel"
            class="border-t border-border p-4"
        >
            <slot />
        </div>
    </Card>
</template>
