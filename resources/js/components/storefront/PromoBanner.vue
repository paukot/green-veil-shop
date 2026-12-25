<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import { CheckIcon, CopyIcon } from '@lucide/vue';
import IconButton from '@/components/ui/IconButton.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Section from '@/components/ui/Section.vue';
import type { PromotionBanner } from '@/types/storefront';
import { formatDiscount } from '@/lib/formatters';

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
        tone="accent"
        aria-labelledby="home-offers-heading"
    >
        <div class="flex flex-col gap-8">
            <PageHeader
                level="section"
                heading-id="home-offers-heading"
                eyebrow="Offers"
                title="Rituals, for less"
                description="Apply a code at checkout or pick an offer in your bag."
            />

            <ul
                aria-label="Promotions"
                class="-mx-4 scrollbar-none flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-3"
            >
                <li
                    v-for="promo in promotions"
                    :key="promo.id"
                    class="flex w-80 shrink-0 snap-start flex-col gap-6 rounded-2xl border border-clay-200 bg-surface-raised p-6 sm:w-auto"
                >
                    <div class="flex flex-col gap-2">
                        <p class="font-serif text-5xl text-clay-700">
                            {{ discountLabel(promo) }}
                            <span class="text-2xl">off</span>
                        </p>
                        <h3 class="text-base font-medium text-ink">
                            {{ promo.name }}
                        </h3>
                        <p
                            v-if="promo.description"
                            class="line-clamp-2 text-sm text-ink-muted"
                        >
                            {{ promo.description }}
                        </p>
                    </div>

                    <div class="mt-auto flex flex-col gap-3">
                        <p
                            v-if="promo.minimum_order"
                            class="text-xs text-ink-subtle"
                        >
                            On orders over
                            {{ promo.minimum_order.formatted }}
                        </p>
                        <div
                            v-if="promo.code"
                            class="flex h-12 items-center justify-between gap-2 rounded-full border border-dashed border-clay-300 pr-2 pl-4"
                        >
                            <span
                                class="font-mono text-sm font-semibold tracking-wider text-ink"
                            >
                                {{ promo.code }}
                            </span>
                            <IconButton
                                :label="`Copy code ${promo.code}`"
                                size="sm"
                                @click="copyCode(promo.code)"
                            >
                                <CheckIcon
                                    v-if="copiedCode === promo.code"
                                    class="size-4 text-success-700"
                                    aria-hidden="true"
                                />
                                <CopyIcon
                                    v-else
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </IconButton>
                        </div>
                        <p v-else class="text-xs font-medium text-rose-700">
                            Applied automatically in your bag
                        </p>
                        <p
                            v-if="promo.code && failedCode === promo.code"
                            class="text-xs font-medium text-danger-600"
                            aria-hidden="true"
                        >
                            Could not copy. Select the code instead.
                        </p>
                    </div>
                </li>
            </ul>
        </div>
        <p class="sr-only" role="status" aria-label="Copy status">
            {{ copyStatus }}
        </p>
    </Section>
</template>
