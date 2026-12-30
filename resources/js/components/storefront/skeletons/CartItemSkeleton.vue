<script setup lang="ts">
import Skeleton from '@/components/ui/Skeleton.vue';
import { cn } from '@/lib/utils';

withDefaults(
    defineProps<{
        count?: number;
        /** drawer: compact divided rows. page: satin panels beside the order summary. */
        layout?: 'drawer' | 'page';
    }>(),
    {
        count: 3,
        layout: 'drawer',
    },
);
</script>

<template>
    <div
        :class="
            cn(
                layout === 'page' &&
                    'grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_25rem]',
            )
        "
    >
        <ul
            :class="
                cn(
                    'flex flex-col',
                    layout === 'page' ? 'gap-4' : 'divide-y divide-border',
                )
            "
            role="status"
            aria-label="Loading bag"
        >
            <li
                v-for="i in count"
                :key="i"
                :class="
                    cn(
                        'flex',
                        layout === 'page'
                            ? 'gap-3 rounded-2xl border border-border bg-surface-raised p-4 sm:gap-4 sm:p-6'
                            : 'gap-4 py-4',
                    )
                "
                aria-hidden="true"
            >
                <Skeleton
                    :class="
                        cn(
                            'aspect-3/4 shrink-0',
                            layout === 'page' ? 'w-24 sm:w-28' : 'w-16',
                        )
                    "
                />
                <div class="flex flex-1 flex-col justify-between gap-2">
                    <div class="flex justify-between gap-4">
                        <Skeleton class="h-5 w-3/5" />
                        <Skeleton class="h-5 w-14" />
                    </div>
                    <Skeleton rounded="full" class="h-10 w-28" />
                </div>
            </li>
        </ul>
        <Skeleton v-if="layout === 'page'" rounded="2xl" class="h-80" />
    </div>
</template>
