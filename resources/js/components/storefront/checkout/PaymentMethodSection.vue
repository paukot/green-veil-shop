<script setup lang="ts">
import { RadioCard, RadioCardGroup, TextareaField } from '@/components/form';
import Badge from '@/components/ui/Badge.vue';
import type { PaymentOptionItem } from '@/types/storefront';

defineProps<{
    options: PaymentOptionItem[];
    errors: { payment_option_id?: string; notes?: string };
}>();

const selectedId = defineModel<number>({ required: true });
const notes = defineModel<string>('notes', { required: true });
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
