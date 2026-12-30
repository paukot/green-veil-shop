<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRightIcon } from '@lucide/vue';
import type { CategoryCardData } from '@/types/storefront';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';

const props = defineProps<{
    category: CategoryCardData;
}>();

const imageUrl = computed(() => resolveStorageUrl(props.category.image));
</script>

<template>
    <Link
        :href="categoryShow.url(category.slug)"
        :aria-labelledby="`category-card-name-${category.id}`"
        prefetch
        class="group relative flex aspect-square flex-col justify-end overflow-hidden rounded-2xl bg-surface-elevated"
    >
        <img
            v-if="imageUrl"
            :src="imageUrl"
            :srcset="category.image_srcset ?? undefined"
            sizes="(min-width: 1024px) 33vw, 50vw"
            alt=""
            class="absolute inset-0 size-full object-cover transition-transform group-hover:scale-103"
            loading="lazy"
            @error="showPlaceholderOnError"
        />
        <div
            class="absolute inset-0 bg-linear-to-t from-surface/95 via-surface/30 to-transparent"
        />
        <div
            class="relative flex items-center justify-between gap-4 p-4 text-ink sm:p-6"
        >
            <h3
                :id="`category-card-name-${category.id}`"
                class="font-serif text-xl sm:text-3xl"
            >
                {{ category.name }}
            </h3>
            <ArrowRightIcon
                class="size-5 shrink-0 transition-transform group-hover:translate-x-1"
                aria-hidden="true"
            />
        </div>
    </Link>
</template>
