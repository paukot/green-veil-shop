<script setup lang="ts">
import type { OrderAddressData } from '@/types/storefront';

defineProps<{
    name: string;
    address: OrderAddressData;
    phone?: string | null;
}>();
</script>

<template>
    <address class="flex flex-col gap-1 text-ink-muted not-italic">
        <span class="font-medium text-ink">{{ name }}</span>
        <span>{{ address.line1 }}</span>
        <span v-if="address.line2">{{ address.line2 }}</span>
        <span>{{ address.city }}, {{ address.postal_code }}</span>
        <span>{{ address.country }}</span>
        <span v-if="phone">{{ phone }}</span>
    </address>
</template>
