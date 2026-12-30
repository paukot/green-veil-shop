<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';

defineProps<{
    isInStock: boolean;
    /** Units left of the selected variant, or null when stock is not tracked. */
    availableQuantity: number | null;
}>();
</script>

<template>
    <div
        class="flex flex-wrap items-center gap-2 text-sm"
        role="status"
        aria-label="Availability"
    >
        <template v-if="isInStock">
            <span class="font-medium text-ink">In stock</span>
            <Badge
                v-if="availableQuantity !== null && availableQuantity <= 5"
                tone="warning"
            >
                Only {{ availableQuantity }} left
            </Badge>
        </template>
        <template v-else>
            <span class="font-medium text-critical">Currently sold out</span>
        </template>
    </div>
</template>
