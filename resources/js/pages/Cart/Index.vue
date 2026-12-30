<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import Container from '@/components/ui/Container.vue';
import { computed, onMounted, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { show as checkoutShow } from '@/actions/App/Http/Controllers/CheckoutController';
import CartEmptyState from '@/components/storefront/cart/CartEmptyState.vue';
import CartItemList from '@/components/storefront/cart/CartItemList.vue';
import CartPromotionCard from '@/components/storefront/cart/CartPromotionCard.vue';
import CartSummaryCard from '@/components/storefront/cart/CartSummaryCard.vue';
import SavedForLaterList from '@/components/storefront/cart/SavedForLaterList.vue';
import CartItemSkeleton from '@/components/storefront/skeletons/CartItemSkeleton.vue';
import { useCart } from '@/composables/useCart';
import { useBagPromotions } from '@/composables/usePromotionCode';
import { useSavedForLater } from '@/composables/useSavedForLater';
import { money } from '@/lib/money';
import type { CartPageProps, DeliveryOptionItem } from '@/types/storefront';
import { index as productsIndex } from '@/routes/products';

const props = defineProps<CartPageProps>();

const cart = useCart();
const saved = useSavedForLater();
const isNavigatingToCheckout = ref(false);

onMounted(() => {
    saved.hydrate();
    cart.initFromServer(
        props.items,
        props.appliedPromotion,
        props.availablePromotions,
    );
});

const { appliedPromotion, availablePromotions } = useBagPromotions({
    applied: () => props.appliedPromotion,
    available: () => props.availablePromotions,
});

/** From the delivery options; null when no option ships free. */
const freeShippingThreshold = computed(
    () => props.summary.free_shipping_threshold,
);

const qualifiesForFreeShipping = computed(() =>
    cart.qualifiesForFreeShipping(freeShippingThreshold.value),
);

/** Re-price delivery against the local bag, so the estimate follows quantity changes immediately. */
const computedDeliveryOptions = computed<DeliveryOptionItem[]>(() => {
    return props.deliveryOptions.map((option) => {
        const isFree =
            option.free_threshold !== null &&
            option.free_threshold !== undefined &&
            cart.subtotal.value.cents >= option.free_threshold.cents;

        return {
            ...option,
            is_free: isFree,
            cost: isFree ? money(0, option.price.currency) : option.price,
        };
    });
});

function dismissWarnings() {
    cart.syncWarnings.value = [];
}

async function proceedToCheckout() {
    if (cart.isEmpty.value || isNavigatingToCheckout.value) return;
    isNavigatingToCheckout.value = true;
    try {
        await cart.flushSync();
        router.visit(checkoutShow.url());
    } catch {
        isNavigatingToCheckout.value = false;
    }
}
</script>

<template>
    <SeoHead title="Your Shopping Bag" noindex />

    <Container class="flex flex-col gap-6 py-8 lg:gap-8 lg:py-12">
        <header
            class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-2"
        >
            <h1 class="font-serif text-4xl tracking-tight text-ink lg:text-5xl">
                Shopping bag
            </h1>
            <Link
                v-if="!cart.isEmpty.value"
                :href="productsIndex.url()"
                prefetch
                class="text-sm font-medium text-accent underline-offset-4 hover:underline"
            >
                Continue shopping
            </Link>
        </header>

        <div
            v-if="!cart.isEmpty.value"
            class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:grid-rows-[auto_1fr] xl:grid-cols-[minmax(0,1fr)_25rem]"
        >
            <section class="min-w-0" aria-label="Your bag">
                <CartItemList
                    :items="cart.items.value"
                    :warnings="cart.syncWarnings.value"
                    :free-shipping-threshold="freeShippingThreshold"
                    @dismiss-warnings="dismissWarnings"
                    @update-quantity="cart.updateQuantity"
                    @remove-item="cart.removeItem"
                    @save-for-later="saved.saveForLater"
                />
            </section>

            <aside
                class="flex min-w-0 flex-col gap-4 lg:sticky lg:top-sticky lg:col-start-2 lg:row-span-2 lg:row-start-1"
                aria-label="Bag summary"
            >
                <CartSummaryCard
                    :item-count="cart.count.value"
                    :subtotal="cart.subtotal.value"
                    :discount="cart.discount.value"
                    :total="cart.total.value"
                    :applied-promotion="appliedPromotion"
                    :qualifies-for-free-shipping="qualifiesForFreeShipping"
                    :delivery-options="computedDeliveryOptions"
                    :is-syncing="cart.isSyncing.value"
                    :is-navigating-to-checkout="isNavigatingToCheckout"
                    :is-empty="cart.isEmpty.value"
                    @checkout="proceedToCheckout"
                />

                <CartPromotionCard
                    :applied-promotion="appliedPromotion"
                    :available-promotions="availablePromotions"
                />
            </aside>

            <!-- After the summary, so on a phone Checkout comes before the saved items. -->
            <SavedForLaterList
                class="min-w-0 lg:col-start-1"
                :items="saved.savedItems.value"
                @move-to-cart="saved.moveToCart"
                @remove-item="saved.removeSavedItem"
            />
        </div>

        <!-- The bag is read from this browser once the page has mounted; until then it is not empty, just unknown. -->
        <CartItemSkeleton
            v-else-if="!cart.isInitialized.value"
            layout="page"
            :count="3"
        />

        <div v-else class="flex flex-col gap-12">
            <CartEmptyState />
            <SavedForLaterList
                :items="saved.savedItems.value"
                @move-to-cart="saved.moveToCart"
                @remove-item="saved.removeSavedItem"
            />
        </div>
    </Container>
</template>
