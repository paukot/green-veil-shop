<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';

/**
 * A small product photo. It is hidden from
 * assistive technology because the product name beside it links to the same page.
 */
defineProps<{
    image?: string | null;
    /** The product page; left out when the product can no longer be opened. */
    href?: string;
    /** Load at once, for pages that may be printed before they are scrolled. */
    eager?: boolean;
}>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        aria-hidden="true"
        :tabindex="href ? -1 : undefined"
        class="block aspect-3/4 shrink-0 overflow-hidden rounded-lg bg-surface-elevated"
    >
        <img
            v-if="image"
            :src="resolveStorageUrl(image)"
            alt=""
            class="size-full object-cover"
            :loading="eager ? 'eager' : 'lazy'"
            @error="showPlaceholderOnError"
        />
    </component>
</template>
