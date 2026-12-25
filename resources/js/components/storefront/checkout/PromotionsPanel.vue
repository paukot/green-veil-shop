<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { CheckIcon, XIcon } from '@lucide/vue';
import { TextInput } from '@/components/form';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import IconButton from '@/components/ui/IconButton.vue';
import { usePromotionCode } from '@/composables/usePromotionCode';
import { formatDiscount } from '@/lib/formatters';
import { cn } from '@/lib/utils';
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
            class="flex items-start gap-3 rounded-lg bg-success-50 p-4"
            role="group"
            aria-label="Applied promotion"
        >
            <span
                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-rose-900 text-cream-50"
            >
                <CheckIcon class="size-4" aria-hidden="true" />
            </span>
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <p
                    class="flex flex-wrap items-center gap-2 text-sm font-medium text-ink"
                >
                    {{ appliedPromotion.name }}
                    <Badge
                        v-if="appliedPromotion.code"
                        tone="success"
                        class="font-mono"
                    >
                        {{ appliedPromotion.code }}
                    </Badge>
                </p>
                <p class="text-xs text-success-700">
                    −{{ appliedPromotion.discount.formatted }} applied
                </p>
            </div>
            <IconButton
                :label="`Remove promotion ${appliedPromotion.code ?? appliedPromotion.name}`"
                size="sm"
                :disabled="isApplying"
                class="-mt-1 -mr-1"
                @click="remove"
            >
                <XIcon class="size-4" aria-hidden="true" />
            </IconButton>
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
                    class="font-mono uppercase"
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
            <p v-if="error" class="text-xs text-danger-600" role="alert">
                {{ error }}
            </p>
            <p
                class="text-xs text-success-700"
                role="status"
                aria-label="Promo code status"
            >
                {{ success }}
            </p>
        </form>

        <div
            v-if="availablePromotions.length > 0"
            class="flex flex-col gap-3 border-t border-border pt-4"
        >
            <p
                :id="offersHeadingId"
                class="text-xs font-semibold tracking-wider text-ink-subtle uppercase"
            >
                Store offers
            </p>
            <ul class="flex flex-col gap-2" :aria-labelledby="offersHeadingId">
                <li
                    v-for="offer in availablePromotions"
                    :key="offer.id"
                    :class="
                        cn(
                            'flex items-center justify-between gap-4 rounded-lg border p-4',
                            offer.is_applied
                                ? 'border-rose-300 bg-success-50'
                                : 'border-border',
                            !offer.is_eligible &&
                                !offer.is_applied &&
                                'border-dashed bg-surface-sunken',
                        )
                    "
                >
                    <div class="flex min-w-0 flex-col gap-1">
                        <p
                            class="flex flex-wrap items-center gap-2 text-sm font-medium text-ink"
                        >
                            {{ offer.name }}
                            <Badge v-if="offer.code" class="font-mono">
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
                            class="text-xs font-medium text-warning-700"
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
