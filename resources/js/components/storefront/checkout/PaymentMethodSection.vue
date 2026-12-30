<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { RadioCard, RadioCardGroup, TextareaField } from '@/components/form';
import Badge from '@/components/ui/Badge.vue';
import type { PaymentOptionItem, SharedProps } from '@/types/storefront';

defineProps<{
    options: PaymentOptionItem[];
    errors: { payment_option_id?: string; notes?: string };
}>();

const selectedId = defineModel<number>({ required: true });
const notes = defineModel<string>('notes', { required: true });

/** On the portfolio demo, card payments run in Stripe test mode with its test card. */
const testCard = computed(() => usePage<SharedProps>().props.demo?.test_card);
</script>

<template>
    <div class="flex flex-col gap-6">
        <RadioCardGroup
            aria-label="Payment method"
            :error="errors.payment_option_id"
        >
            <RadioCard
                v-for="option in options"
                :key="option.id"
                v-model="selectedId"
                :value="option.id"
                name="payment_option"
                align="start"
                :title="option.name"
                :description="option.description"
            >
                <template #badge>
                    <Badge v-if="option.driver === 'stripe'" tone="brand">
                        Card · Apple Pay
                    </Badge>
                </template>
                <template #description>
                    <span
                        v-if="option.description"
                        class="mt-1 block text-xs text-ink-muted"
                    >
                        {{ option.description }}
                    </span>
                    <span
                        v-if="testCard && option.driver === 'stripe'"
                        class="mt-2 block rounded-md bg-accent-tint px-2 py-1.5 text-xs text-accent"
                    >
                        Demo: Stripe test mode. Pay with card
                        <span class="font-semibold whitespace-nowrap">{{
                            testCard.number
                        }}</span
                        >, {{ testCard.expiry }}, {{ testCard.cvc }}.
                    </span>
                </template>
            </RadioCard>
        </RadioCardGroup>

        <TextareaField
            id="order_notes"
            v-model="notes"
            label="Order notes"
            subtext="optional"
            :rows="3"
            placeholder="Delivery instructions or anything we should know…"
            :error="errors.notes"
        />
    </div>
</template>
