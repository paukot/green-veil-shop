<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import FavouriteButton from '@/components/storefront/FavouriteButton.vue';
import type { ProductCardData } from '@/types/storefront';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Price from '@/components/ui/Price.vue';
import StarRating from '@/components/ui/StarRating.vue';
import { showPlaceholderOnError } from '@/lib/utils';
import { toCartLine, useCart } from '@/composables/useCart';
import { MinusIcon, PlusIcon, Trash2Icon } from '@lucide/vue';

const props = defineProps<{
    product: ProductCardData;
}>();

const cart = useCart();

/** Only a single-variant product can go straight into the bag; the rest need a choice first. */
const quickAddVariant = computed(() => props.product.quick_add_variant);

const cartItem = computed(() => {
    const variant = quickAddVariant.value;

    return variant
        ? cart.items.value.find((item) => item.variant_id === variant.id)
        : undefined;
});

const quantityInCart = computed(() => cartItem.value?.quantity ?? 0);

const isMaxStockReached = computed(() => {
    const available = quickAddVariant.value?.available_quantity;

    return (
        available !== null &&
        available !== undefined &&
        quantityInCart.value >= available
    );
});

/** Under the price: how many options there are and the pack size. */
const sizeDetails = computed(() => {
    const { variants_count, volume, unit } = props.product;

    return [
        variants_count > 1 && `${variants_count} options`,
        volume && `${volume} ${unit || 'ml'}`,
    ].filter(Boolean);
});

function addToBag() {
    const variant = quickAddVariant.value;
    if (!variant || !variant.is_in_stock) return;
    cart.addItem(toCartLine(props.product, variant), 1);
}

function incrementInBag() {
    const variant = quickAddVariant.value;
    if (!variant || isMaxStockReached.value) return;
    cart.updateQuantity(variant.id, quantityInCart.value + 1);
}

function decrementFromBag() {
    const variant = quickAddVariant.value;
    if (!variant) return;

    // Dropping to zero removes the line.
    cart.updateQuantity(variant.id, quantityInCart.value - 1);
}
</script>

<template>
    <article
        class="group @container relative flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-surface-raised shadow-satin transition hover:-translate-y-0.5 hover:border-border-hover"
        :aria-labelledby="`product-card-name-${product.id}`"
        :data-product-id="product.id"
    >
        <!-- Edge to edge: the card clips the photo. The overlays share the text padding below. -->
        <div class="relative aspect-3/4 bg-surface-elevated">
            <Link
                :href="productShow.url(product.slug)"
                prefetch
                class="block size-full overflow-hidden"
                tabindex="-1"
                aria-hidden="true"
            >
                <img
                    :src="product.main_image"
                    :srcset="product.main_image_srcset ?? undefined"
                    sizes="(min-width: 1280px) 24rem, (min-width: 1024px) 30vw, 50vw"
                    :alt="product.name"
                    class="size-full object-cover transition-transform group-hover:scale-103"
                    loading="lazy"
                    @error="showPlaceholderOnError"
                />
            </Link>

            <div
                class="pointer-events-none absolute top-3 left-3 flex flex-col items-start gap-2 @2xs:top-5 @2xs:left-5"
            >
                <Badge v-if="product.discount_percentage" tone="inverse">
                    <span class="sr-only">Discount </span>-{{
                        product.discount_percentage
                    }}%
                </Badge>
                <Badge v-if="!product.is_in_stock" tone="neutral">
                    Sold out
                </Badge>
            </div>

            <FavouriteButton
                :product-id="product.id"
                :product-name="product.name"
                class="absolute top-3 right-3 @2xs:top-5 @2xs:right-5"
            />
        </div>

        <!-- Details -->
        <div class="flex flex-1 flex-col gap-2 p-3 @2xs:p-5">
            <h3
                :id="`product-card-name-${product.id}`"
                class="font-serif text-base text-ink @2xs:text-xl"
            >
                <Link
                    :href="productShow.url(product.slug)"
                    prefetch
                    class="line-clamp-2 transition-colors hover:text-accent"
                >
                    {{ product.name }}
                </Link>
            </h3>

            <p
                v-if="product.rating_count > 0 && product.rating_avg"
                class="flex items-center gap-1.5 text-xs text-ink-muted"
            >
                <StarRating :value="product.rating_avg" size="xs" />
                <span class="tabular-nums">
                    ({{ product.rating_count
                    }}<span class="sr-only">
                        {{
                            product.rating_count === 1 ? 'review' : 'reviews'
                        }}</span
                    >)
                </span>
            </p>

            <!-- Narrow cards stack the price and the action; the action keeps its height either way. -->
            <div
                class="mt-auto flex flex-col gap-3 pt-2 @2xs:flex-row @2xs:items-end @2xs:justify-between"
            >
                <div class="flex min-w-0 flex-col gap-1">
                    <Price
                        v-if="product.price"
                        :amount="product.price"
                        :compare-at="product.compare_at_price"
                        :is-from="product.has_price_range"
                    />
                    <p
                        v-if="
                            sizeDetails.length > 0 ||
                            product.formatted_unit_price
                        "
                        class="text-xs text-ink-muted tabular-nums"
                    >
                        {{ sizeDetails.join(' · ') }}
                        <span v-if="product.formatted_unit_price" class="block">
                            {{ product.formatted_unit_price }}
                        </span>
                    </p>
                </div>

                <Button
                    v-if="product.is_in_stock && !quickAddVariant"
                    :href="productShow.url(product.slug)"
                    variant="outline"
                >
                    Choose<span class="sr-only">
                        options for {{ product.name }}</span
                    >
                </Button>

                <template v-else-if="product.is_in_stock">
                    <Button
                        v-if="quantityInCart === 0"
                        variant="outline"
                        @click="addToBag"
                    >
                        <template #icon>
                            <PlusIcon class="size-4" aria-hidden="true" />
                        </template>
                        Add<span class="sr-only">
                            {{ product.name }} to bag</span
                        >
                    </Button>

                    <div
                        v-else
                        class="flex h-12 shrink-0 items-center justify-between rounded-lg bg-accent text-on-accent"
                        role="group"
                        :aria-label="`${product.name} in bag`"
                    >
                        <button
                            type="button"
                            class="flex size-12 items-center justify-center rounded-l-lg transition-colors hover:bg-accent-hover"
                            :aria-label="
                                quantityInCart === 1
                                    ? `Remove ${product.name} from bag`
                                    : `Decrease ${product.name} quantity`
                            "
                            @click="decrementFromBag"
                        >
                            <Trash2Icon
                                v-if="quantityInCart === 1"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <MinusIcon
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                        </button>
                        <output
                            class="w-6 text-center text-sm font-semibold tabular-nums"
                            aria-label="Current quantity"
                            aria-live="polite"
                        >
                            {{ quantityInCart }}
                        </output>
                        <button
                            type="button"
                            class="flex size-12 items-center justify-center rounded-r-lg transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="isMaxStockReached"
                            :aria-label="`Add another ${product.name} to bag`"
                            @click="incrementInBag"
                        >
                            <PlusIcon class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </article>
</template>
