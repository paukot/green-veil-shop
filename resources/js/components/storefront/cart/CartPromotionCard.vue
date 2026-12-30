<script setup lang="ts">
import PromotionsPanel from '@/components/storefront/checkout/PromotionsPanel.vue';
import Card from '@/components/ui/Card.vue';
import type {
    AppliedPromotionData,
    AvailablePromotionData,
} from '@/types/storefront';

defineProps<{
    appliedPromotion: AppliedPromotionData | null;
    availablePromotions: AvailablePromotionData[];
}>();
</script>

<template>
    <Card
        as="section"
        class="flex flex-col gap-4"
        aria-labelledby="cart-promotions-heading"
    >
        <h2
            id="cart-promotions-heading"
            class="font-serif text-2xl tracking-tight text-ink"
        >
            Promotions
        </h2>
        <PromotionsPanel
            :applied-promotion="appliedPromotion"
            :available-promotions="availablePromotions"
        />
    </Card>
</template>
