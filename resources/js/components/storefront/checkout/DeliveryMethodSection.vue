<script setup lang="ts">
import { RadioCard, RadioCardGroup } from '@/components/form';
import Badge from '@/components/ui/Badge.vue';
import type { DeliveryOptionItem } from '@/types/storefront';

defineProps<{
    options: DeliveryOptionItem[];
    error?: string;
}>();

const selectedId = defineModel<number>({ required: true });
</script>

<template>
    <RadioCardGroup aria-label="Delivery method" :error="error">
        <RadioCard
            v-for="option in options"
            :key="option.id"
            v-model="selectedId"
            :value="option.id"
            name="delivery_option"
            :title="option.name"
            :subtitle="option.delivery_label ?? undefined"
            :description="option.description"
        >
            <template #trailing>
                <Badge v-if="option.cost.cents === 0" tone="success">
                    Free
                </Badge>
                <span
                    v-else
                    class="text-sm font-semibold text-ink tabular-nums"
                >
                    {{ option.cost.formatted }}
                </span>
            </template>
        </RadioCard>
    </RadioCardGroup>
</template>
