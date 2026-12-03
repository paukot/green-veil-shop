<script setup lang="ts">
import Skeleton from '@/components/ui/Skeleton.vue';
</script>

<template>
    <div class="flex flex-col gap-6" role="status" aria-label="Loading filters">
        <div
            v-for="section in 6"
            :key="section"
            class="flex flex-col gap-3 border-b border-border pb-6"
            aria-hidden="true"
        >
            <Skeleton class="h-4 w-2/5" />
            <Skeleton class="h-3 w-4/5" />
            <Skeleton class="h-3 w-3/5" />
        </div>
    </div>
</template>
