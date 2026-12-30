<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import { CheckIcon, CopyIcon } from '@lucide/vue';
import IconButton from '@/components/ui/IconButton.vue';
import Section from '@/components/ui/Section.vue';
import type { PromotionBanner } from '@/types/storefront';
import { formatDiscount } from '@/lib/formatters';
import { formatShort } from '@/lib/money';

defineProps<{
    promotions: PromotionBanner[];
}>();

const copiedCode = ref<string | null>(null);
const failedCode = ref<string | null>(null);
let resetTimer: ReturnType<typeof setTimeout> | null = null;

/** Browsers can refuse clipboard access, so success is only reported once the write went through. */
async function copyCode(code: string): Promise<void> {
    let isCopied = false;

    try {
        await navigator.clipboard.writeText(code);
        isCopied = true;
    } catch {
        // Refused, or no clipboard at all (an insecure page): the shopper is told below.
    }

    copiedCode.value = isCopied ? code : null;
    failedCode.value = isCopied ? null : code;

    if (resetTimer) clearTimeout(resetTimer);
    resetTimer = setTimeout(
        () => {
            copiedCode.value = null;
            failedCode.value = null;
        },
        isCopied ? 2500 : 6000,
    );
}

const copyStatus = computed(() => {
    if (copiedCode.value) return `Code ${copiedCode.value} copied`;
    if (failedCode.value) return `Could not copy code ${failedCode.value}`;

    return '';
});

onUnmounted(() => {
    if (resetTimer) clearTimeout(resetTimer);
});

function discountLabel(promo: PromotionBanner): string {
    return formatDiscount(promo.discount_type, promo.discount_value);
}
</script>

<template>
    <Section
        v-if="promotions.length > 0"
        spacing="sm"
        aria-labelledby="home-offers-heading"
    >
        <div class="grid gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="flex flex-col gap-3 lg:col-span-4">
                <h2
                    id="home-offers-heading"
                    class="font-serif text-3xl tracking-tight text-ink lg:text-4xl"
                >
                    Current offers
                </h2>
                <p class="max-w-sm text-base text-pretty text-ink-muted">
                    Apply a code at checkout or pick an offer in your bag.
                </p>
            </div>

            <ul
                aria-label="Promotions"
                class="divide-y divide-border border-y border-border lg:col-span-8"
            >
                <li
                    v-for="promo in promotions"
                    :key="promo.id"
                    class="flex flex-wrap items-center gap-x-6 gap-y-2 py-4 sm:flex-nowrap"
                >
                    <p class="w-28 shrink-0 text-lg text-accent tabular-nums">
                        {{ discountLabel(promo) }} off
                    </p>
                    <div
                        class="order-last flex w-full min-w-0 flex-col sm:order-none sm:w-auto sm:flex-1"
                    >
                        <h3 class="text-sm font-medium text-ink">
                            {{ promo.name }}
                        </h3>
                        <p
                            v-if="promo.description"
                            class="text-sm text-ink-muted"
                        >
                            {{ promo.description }}
                        </p>
                        <p
                            v-if="promo.minimum_order"
                            class="text-xs text-ink-muted"
                        >
                            On orders over
                            {{ formatShort(promo.minimum_order) }}
                        </p>
                        <p
                            v-if="promo.code && failedCode === promo.code"
                            class="text-xs font-medium text-critical"
                            aria-hidden="true"
                        >
                            Could not copy. Select the code instead.
                        </p>
                    </div>
                    <div
                        v-if="promo.code"
                        class="ml-auto flex shrink-0 items-center gap-1"
                    >
                        <span class="text-sm text-ink tabular-nums">
                            {{ promo.code }}
                        </span>
                        <IconButton
                            :label="`Copy code ${promo.code}`"
                            @click="copyCode(promo.code)"
                        >
                            <CheckIcon
                                v-if="copiedCode === promo.code"
                                class="size-4 text-sage"
                                aria-hidden="true"
                            />
                            <CopyIcon
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                        </IconButton>
                    </div>
                    <p v-else class="ml-auto shrink-0 text-xs text-sage">
                        Applied in your bag
                    </p>
                </li>
            </ul>
        </div>
        <p class="sr-only" role="status" aria-label="Copy status">
            {{ copyStatus }}
        </p>
    </Section>
</template>
