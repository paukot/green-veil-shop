<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { CheckIcon, XIcon } from '@lucide/vue';
import { TextInput } from '@/components/form';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import IconButton from '@/components/ui/IconButton.vue';
import { usePromotionCode } from '@/composables/usePromotionCode';
import { formatDiscount } from '@/lib/formatters';
import type {
    AppliedPromotionData,
    AvailablePromotionData,
} from '@/types/storefront';

/**
 * Applied promotion, promo-code form and the list of store offers. One component for the
 * bag, the desktop checkout summary and the mobile checkout summary.
 */
const props = withDefaults(
    defineProps<{
        /** Optional deterministic id prefix for the promo input (defaults to a generated id). */
        idPrefix?: string;
        appliedPromotion?: AppliedPromotionData | null;
        availablePromotions?: AvailablePromotionData[];
    }>(),
    {
        appliedPromotion: null,
        availablePromotions: () => [],
    },
);

const { isApplying, error, success, applyCode, applyOffer, remove } =
    usePromotionCode();

const isListedOffer = computed(() =>
    props.availablePromotions.some((offer) => offer.is_applied),
);

const code = ref('');
const generatedId = useId();
const inputId = computed(() =>
    props.idPrefix ? `${props.idPrefix}-promo-code` : generatedId,
);
const offersHeadingId = useId();

function submit() {
    const trimmed = code.value.trim();
    if (!trimmed) return;
    applyCode(trimmed);
    code.value = '';
}
</script>

<template>
    <div class="flex flex-col gap-4">
        <div
            v-if="appliedPromotion"
            class="flex flex-col items-start gap-2"
            role="group"
            aria-label="Applied promotion"
        >
            <div
                class="flex min-h-10 max-w-full items-center gap-2 rounded-lg border border-sage/30 bg-sage-tint pl-4 text-sm font-medium text-sage"
            >
                <CheckIcon class="size-4 shrink-0" aria-hidden="true" />
                <p class="min-w-0 py-1 wrap-anywhere tabular-nums">
                    {{ appliedPromotion.code ?? appliedPromotion.name }}
                    <span class="whitespace-nowrap">
                        <span aria-hidden="true">· </span>−{{
                            appliedPromotion.discount.formatted
                        }}
                    </span>
                </p>
                <IconButton
                    :label="`Remove promotion ${appliedPromotion.code ?? appliedPromotion.name}`"
                    size="sm"
                    :disabled="isApplying"
                    class="size-10 h-auto self-stretch rounded-l-none rounded-r-[7px] text-sage"
                    @click="remove"
                >
                    <XIcon class="size-4" aria-hidden="true" />
                </IconButton>
            </div>
            <!-- A code that is not a listed store offer would otherwise lose its name. -->
            <p
                v-if="appliedPromotion.code && !isListedOffer"
                class="text-sm text-ink-muted"
            >
                {{ appliedPromotion.name }}
            </p>
        </div>

        <form
            class="flex flex-col gap-2"
            aria-label="Apply a promotion"
            @submit.prevent="submit"
        >
            <label :for="inputId" class="text-sm font-medium text-ink">
                Promo code
            </label>
            <div class="flex gap-2">
                <TextInput
                    :id="inputId"
                    v-model="code"
                    placeholder="Enter code"
                    class="uppercase"
                    :disabled="isApplying"
                    autocomplete="off"
                />
                <Button
                    type="submit"
                    variant="outline"
                    :loading="isApplying"
                    :disabled="!code.trim()"
                >
                    Apply<span class="sr-only"> promo code</span>
                </Button>
            </div>
            <p v-if="error" class="text-sm text-critical" role="alert">
                {{ error }}
            </p>
            <p
                class="text-sm text-sage"
                role="status"
                aria-label="Promo code status"
            >
                {{ success }}
            </p>
        </form>

        <div
            v-if="availablePromotions.length > 0"
            class="flex flex-col gap-1 border-t border-border pt-4"
        >
            <p :id="offersHeadingId" class="text-xs text-ink-muted">
                Store offers
            </p>
            <ul
                class="flex flex-col divide-y divide-border"
                :aria-labelledby="offersHeadingId"
            >
                <li
                    v-for="offer in availablePromotions"
                    :key="offer.id"
                    class="flex items-center justify-between gap-4 py-3 last:pb-0"
                >
                    <div class="flex min-w-0 flex-col gap-1">
                        <p
                            class="flex flex-wrap items-center gap-2 text-sm font-medium text-ink"
                        >
                            {{ offer.name }}
                            <Badge v-if="offer.code">
                                {{ offer.code }}
                            </Badge>
                        </p>
                        <p class="text-xs text-ink-muted">
                            {{
                                formatDiscount(
                                    offer.discount_type,
                                    offer.discount_value,
                                )
                            }}
                            off
                            <template v-if="offer.minimum_order">
                                · orders over
                                {{ offer.minimum_order.formatted }}
                            </template>
                        </p>
                        <p
                            v-if="
                                !offer.is_eligible &&
                                offer.amount_needed.cents > 0
                            "
                            class="text-xs font-medium text-accent"
                        >
                            Add {{ offer.amount_needed.formatted }} more to
                            unlock
                        </p>
                    </div>
                    <Badge v-if="offer.is_applied" tone="success">
                        <CheckIcon class="size-3" aria-hidden="true" />
                        Applied
                    </Badge>
                    <Button
                        v-else-if="offer.is_eligible"
                        size="sm"
                        variant="outline"
                        :disabled="isApplying"
                        @click="applyOffer(offer.id)"
                    >
                        {{ appliedPromotion ? 'Switch' : 'Apply'
                        }}<span class="sr-only"> offer {{ offer.name }}</span>
                    </Button>
                    <Badge v-else>Locked</Badge>
                </li>
            </ul>
        </div>
    </div>
</template>
