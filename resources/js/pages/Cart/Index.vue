<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import Container from '@/components/ui/Container.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import { computed, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { show as checkoutShow } from '@/actions/App/Http/Controllers/CheckoutController';
import CartEmptyState from '@/components/storefront/cart/CartEmptyState.vue';
import CartItemList from '@/components/storefront/cart/CartItemList.vue';
import CartPromotionCard from '@/components/storefront/cart/CartPromotionCard.vue';
import CartSummaryCard from '@/components/storefront/cart/CartSummaryCard.vue';
import SavedForLaterList from '@/components/storefront/cart/SavedForLaterList.vue';
import { useCart } from '@/composables/useCart';
import { usePromotionCode } from '@/composables/usePromotionCode';
import { useSavedForLater } from '@/composables/useSavedForLater';
import { money } from '@/lib/money';
import type { CartPageProps, DeliveryOptionItem } from '@/types/storefront';
import { RefreshCwIcon, ShieldCheckIcon } from '@lucide/vue';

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

const {
    appliedPromotion,
    availablePromotions,
    isApplying: isApplyingPromo,
    error: promoError,
    success: promoSuccess,
    applyCode,
    applyOffer,
    remove: removePromotion,
} = usePromotionCode({
    applied: () => props.appliedPromotion,
    available: () => props.availablePromotions,
});

/** From the delivery options; null when no option ships free. */
const freeShippingThreshold = computed(
    () => props.summary.free_shipping_threshold,
);

const freeShippingProgress = computed(() => {
    return cart.freeShippingProgress(freeShippingThreshold.value);
});

const qualifiesForFreeShipping = computed(() => {
    return cart.qualifiesForFreeShipping(freeShippingThreshold.value);
});

const amountUntilFreeShipping = computed(() => {
    return cart.amountUntilFreeShipping(freeShippingThreshold.value);
});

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

    <Container class="flex flex-col gap-8 py-8 lg:gap-12 lg:py-12">
        <PageHeader eyebrow="Your bag" title="Shopping bag" />

        <div
            v-if="!cart.isEmpty.value"
            class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-12"
        >
            <section
                class="flex min-w-0 flex-col gap-12 lg:col-span-8"
                aria-label="Bag items"
            >
                <CartItemList
                    :items="cart.items.value"
                    :warnings="cart.syncWarnings.value"
                    :free-shipping-progress="freeShippingProgress"
                    :qualifies-for-free-shipping="qualifiesForFreeShipping"
                    :amount-until-free-shipping="amountUntilFreeShipping"
                    :has-free-shipping="freeShippingThreshold !== null"
                    @dismiss-warnings="dismissWarnings"
                    @update-quantity="cart.updateQuantity"
                    @remove-item="cart.removeItem"
                    @save-for-later="saved.saveForLater"
                />

                <SavedForLaterList
                    :items="saved.savedItems.value"
                    @move-to-cart="saved.moveToCart"
                    @remove-item="saved.removeSavedItem"
                />
            </section>

            <aside
                class="flex flex-col gap-6 lg:sticky lg:top-sticky lg:col-span-4"
                aria-label="Order summary"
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
                    :is-applying="isApplyingPromo"
                    :error="promoError"
                    :success="promoSuccess"
                    @apply-code="applyCode"
                    @apply-offer="applyOffer"
                    @remove="removePromotion"
                />

                <ul
                    class="flex flex-col gap-3 px-2 text-sm text-ink-muted"
                    aria-label="Store guarantees"
                >
                    <li class="flex items-center gap-3">
                        <ShieldCheckIcon
                            class="size-4 text-rose-700"
                            aria-hidden="true"
                        />
                        Secure, encrypted checkout
                    </li>
                    <li class="flex items-center gap-3">
                        <RefreshCwIcon
                            class="size-4 text-rose-700"
                            aria-hidden="true"
                        />
                        30-day returns and exchanges
                    </li>
                </ul>
            </aside>
        </div>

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
