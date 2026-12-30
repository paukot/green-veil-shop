<script setup lang="ts">
import Skeleton from '@/components/ui/Skeleton.vue';
</script>

<template>
    <div
        class="@container flex flex-col overflow-hidden rounded-2xl border border-border bg-surface-raised"
        aria-hidden="true"
    >
        <Skeleton rounded="none" class="aspect-3/4 w-full" />
        <div class="flex flex-col gap-2 p-3 @2xs:p-5">
            <Skeleton class="h-12 w-full @2xs:h-14" />
            <div
                class="flex flex-col gap-3 pt-2 @2xs:flex-row @2xs:items-end @2xs:justify-between"
            >
                <Skeleton class="h-15 w-24" />
                <Skeleton rounded="full" class="h-12 w-full @2xs:w-24" />
            </div>
        </div>
    </div>
</template>
