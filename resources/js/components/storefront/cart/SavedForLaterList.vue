<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';
import type { CartItemData } from '@/types/storefront';
import { cartLineLabel } from '@/lib/formatters';
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';
import { ShoppingBagIcon, Trash2Icon } from '@lucide/vue';
import Button from '@/components/ui/Button.vue';
import IconButton from '@/components/ui/IconButton.vue';

defineProps<{
    items: CartItemData[];
}>();

const emit = defineEmits<{
    (e: 'move-to-cart', variantId: number): void;
    (e: 'remove-item', variantId: number): void;
}>();
</script>

<template>
    <section
        v-if="items.length > 0"
        class="flex flex-col gap-4"
        aria-labelledby="saved-for-later-heading"
    >
        <h2
            id="saved-for-later-heading"
            class="flex items-baseline gap-2 font-serif text-2xl text-ink"
        >
            Saved for later
            <span class="font-sans text-sm text-ink-subtle">{{
                items.length
            }}</span>
        </h2>

        <ul
            class="flex flex-col divide-y divide-border border-y border-border"
            aria-label="Saved items"
        >
            <li
                v-for="item in items"
                :key="item.variant_id"
                :aria-labelledby="`saved-line-${item.variant_id}-name`"
                :data-variant-id="item.variant_id"
                class="flex items-center gap-4 py-4"
            >
                <component
                    :is="item.slug ? Link : 'div'"
                    :href="item.slug ? productShow.url(item.slug) : undefined"
                    aria-hidden="true"
                    :tabindex="item.slug ? -1 : undefined"
                    class="size-16 shrink-0 overflow-hidden rounded-lg bg-surface-sunken"
                >
                    <img
                        v-if="item.image"
                        :src="resolveStorageUrl(item.image)"
                        alt=""
                        class="size-full object-cover"
                        loading="lazy"
                        @error="showPlaceholderOnError"
                    />
                </component>

                <div class="flex min-w-0 flex-1 flex-col gap-1">
                    <component
                        :is="item.slug ? Link : 'span'"
                        :id="`saved-line-${item.variant_id}-name`"
                        :href="
                            item.slug ? productShow.url(item.slug) : undefined
                        "
                        class="truncate font-serif text-base text-ink hover:text-rose-800"
                    >
                        {{ item.name }}
                    </component>
                    <p v-if="item.variant_name" class="text-sm text-ink-muted">
                        {{ item.variant_name }}
                    </p>
                    <p class="text-sm text-ink-muted tabular-nums">
                        {{ item.price.formatted }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        @click="emit('move-to-cart', item.variant_id)"
                    >
                        <template #icon>
                            <ShoppingBagIcon
                                class="size-4"
                                aria-hidden="true"
                            />
                        </template>
                        Move to bag
                        <span class="sr-only">{{ cartLineLabel(item) }}</span>
                    </Button>
                    <IconButton
                        :label="`Remove ${cartLineLabel(item)} from saved items`"
                        size="sm"
                        class="hover:text-danger-600"
                        @click="emit('remove-item', item.variant_id)"
                    >
                        <Trash2Icon class="size-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </li>
        </ul>
    </section>
</template>
