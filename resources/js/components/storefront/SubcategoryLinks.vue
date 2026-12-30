<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import Chip from '@/components/ui/Chip.vue';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import { cn } from '@/lib/utils';
import type { SlugReference } from '@/types/storefront';

const props = defineProps<{
    categories: SlugReference[];
}>();

/** About what fits on one desktop line. */
const ONE_LINE_COUNT = 7;

const listId = useId();
const isExpanded = ref(false);
const isLong = computed(() => props.categories.length > ONE_LINE_COUNT);
</script>

<template>
    <!-- One line that scrolls sideways, so a department with forty subcategories does not bury its products. -->
    <div class="flex items-start gap-4">
        <nav
            :id="listId"
            aria-label="Subcategories"
            :class="
                cn(
                    '-my-1 flex min-w-0 flex-1 gap-2 py-1',
                    isExpanded ? 'flex-wrap' : 'scrollbar-none overflow-x-auto',
                    isLong && !isExpanded && 'mask-r-from-90%',
                )
            "
        >
            <Chip
                v-for="category in categories"
                :key="category.id"
                :href="categoryShow.url(category.slug)"
            >
                {{ category.name }}
            </Chip>
        </nav>
        <button
            v-if="isLong"
            type="button"
            class="flex h-8 shrink-0 items-center text-sm font-medium text-accent underline-offset-4 hover:underline"
            :aria-expanded="isExpanded"
            :aria-controls="listId"
            @click="isExpanded = !isExpanded"
        >
            {{ isExpanded ? 'Show less' : `Show all ${categories.length}` }}
        </button>
    </div>
</template>
