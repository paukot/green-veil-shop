<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';
import type { CartItemData } from '@/types/storefront';
import { cartLineLabel } from '@/lib/formatters';
import { ShoppingBagIcon, Trash2Icon } from '@lucide/vue';
import ProductThumbnail from '@/components/storefront/ProductThumbnail.vue';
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
            class="flex items-baseline gap-3 font-serif text-2xl tracking-tight text-ink"
        >
            Saved for later
            <span class="font-sans text-sm text-ink-muted tabular-nums">{{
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
                <ProductThumbnail
                    :image="item.image"
                    :href="item.slug ? productShow.url(item.slug) : undefined"
                    class="w-14"
                />

                <div
                    class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-x-4 gap-y-2"
                >
                    <div class="flex min-w-32 flex-1 flex-col gap-1">
                        <component
                            :is="item.slug ? Link : 'span'"
                            :id="`saved-line-${item.variant_id}-name`"
                            :href="
                                item.slug
                                    ? productShow.url(item.slug)
                                    : undefined
                            "
                            class="font-serif text-base leading-5 text-ink transition-colors hover:text-accent"
                        >
                            {{ item.name }}
                        </component>
                        <p
                            v-if="item.variant_name"
                            class="text-sm text-ink-muted"
                        >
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
                            class="h-10"
                            @click="emit('move-to-cart', item.variant_id)"
                        >
                            <template #icon>
                                <ShoppingBagIcon
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </template>
                            Move to bag
                            <span class="sr-only">{{
                                cartLineLabel(item)
                            }}</span>
                        </Button>
                        <IconButton
                            :label="`Remove ${cartLineLabel(item)} from saved items`"
                            size="sm"
                            class="-mr-2 size-10 text-ink-muted hover:text-critical"
                            @click="emit('remove-item', item.variant_id)"
                        >
                            <Trash2Icon class="size-4" aria-hidden="true" />
                        </IconButton>
                    </div>
                </div>
            </li>
        </ul>
    </section>
</template>
