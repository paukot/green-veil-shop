<script setup lang="ts">
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ShoppingBagIcon, Trash2Icon } from '@lucide/vue';
import { QuantityInput } from '@/components/form';
import ProductThumbnail from '@/components/storefront/ProductThumbnail.vue';
import FreeShippingProgress from '@/components/storefront/cart/FreeShippingProgress.vue';
import CartItemSkeleton from '@/components/storefront/skeletons/CartItemSkeleton.vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import IconButton from '@/components/ui/IconButton.vue';
import { useCart } from '@/composables/useCart';
import { usePointerDownOutside } from '@/composables/usePointerDownOutside';
import { cartLineLabel } from '@/lib/formatters';
import { index as cartIndex } from '@/routes/cart';
import { index as productsIndex } from '@/routes/products';
import { show as productShow } from '@/actions/App/Http/Controllers/ProductController';

const cart = useCart();

const page = usePage();
const container = ref<HTMLElement | null>(null);
const panel = ref<HTMLElement | null>(null);
const badgeCount = computed(() => cart.badgeCount(page.props.cart?.count));

function toggle() {
    if (cart.isMiniBagOpen.value) {
        cart.closeMiniBag();
    } else {
        cart.openMiniBag();
    }
}

function onKeydown(event: KeyboardEvent) {
    if (event.key !== 'Escape' || !cart.isMiniBagOpen.value) {
        return;
    }

    // Adding a product opens the bag without moving focus, so only take it back from inside.
    if (panel.value?.contains(document.activeElement)) {
        container.value?.querySelector('button')?.focus();
    }

    cart.closeMiniBag();
}

/** Tabbing past the panel closes it; focus lost to nothing (a removed line) does not. */
function onFocusOut(event: FocusEvent) {
    if (
        event.relatedTarget instanceof Node &&
        !container.value?.contains(event.relatedTarget)
    ) {
        cart.closeMiniBag();
    }
}

/** The pressed button leaves with its line, so keep keyboard focus in the panel. */
async function removeItem(variantId: number) {
    cart.removeItem(variantId);
    await nextTick();
    panel.value?.focus();
}

usePointerDownOutside(container, () => cart.closeMiniBag());
watch(
    () => page.url,
    () => cart.closeMiniBag(),
);
onMounted(() => document.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));

/** From the delivery options; null when no option ships free. */
const freeShippingThreshold = computed(
    () => page.props.cart?.free_shipping_threshold ?? null,
);

const isLoading = computed(
    () => !cart.isInitialized.value && cart.isEmpty.value,
);

/** Items saved to the account on another device that this browser has not loaded yet. */
const serverOnlyCount = computed(() =>
    cart.isEmpty.value ? cart.badgeCount(page.props.cart?.count) : 0,
);
</script>

<template>
    <!-- Below sm the panel hangs from the sticky header instead, so it can span the screen. -->
    <div ref="container" class="sm:relative" @focusout="onFocusOut">
        <IconButton
            label="Shopping bag"
            :badge="badgeCount"
            :badge-label="`${badgeCount} ${badgeCount === 1 ? 'item' : 'items'}`"
            :aria-expanded="cart.isMiniBagOpen.value"
            aria-controls="mini-bag"
            @click="toggle"
        >
            <ShoppingBagIcon class="size-6" aria-hidden="true" />
        </IconButton>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="-translate-y-1 opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="-translate-y-1 opacity-0"
        >
            <div
                v-if="cart.isMiniBagOpen.value"
                id="mini-bag"
                ref="panel"
                role="group"
                aria-labelledby="mini-bag-title"
                tabindex="-1"
                class="absolute inset-x-4 top-full z-50 mt-2 flex max-h-[min(32rem,calc(100dvh-10rem))] flex-col overflow-y-auto rounded-lg border border-border bg-surface-raised shadow-lg outline-none sm:right-0 sm:left-auto sm:w-96"
            >
                <div
                    class="flex shrink-0 items-center gap-3 border-b border-border px-4 py-3"
                >
                    <h2 id="mini-bag-title" class="font-serif text-lg text-ink">
                        Your bag
                    </h2>
                    <Badge v-if="cart.count.value > 0">
                        {{ cart.count.value
                        }}<span class="sr-only">{{
                            cart.count.value === 1 ? ' item' : ' items'
                        }}</span>
                    </Badge>
                </div>

                <div
                    v-if="!cart.isEmpty.value && freeShippingThreshold"
                    class="shrink-0 border-b border-border px-4 py-3"
                >
                    <FreeShippingProgress :threshold="freeShippingThreshold" />
                </div>

                <div v-if="isLoading" class="p-4">
                    <CartItemSkeleton :count="2" />
                </div>

                <div v-else-if="serverOnlyCount > 0" class="p-4">
                    <EmptyState
                        :title="`You have ${serverOnlyCount} ${serverOnlyCount === 1 ? 'item' : 'items'} in your bag`"
                        description="Your bag was saved to your account. Open it to see everything."
                        class="gap-4 border-0 px-0 py-4"
                    >
                        <template #icon>
                            <ShoppingBagIcon aria-hidden="true" />
                        </template>
                        <template #actions>
                            <Button
                                :href="cartIndex.url()"
                                @click="cart.closeMiniBag()"
                            >
                                View bag
                            </Button>
                        </template>
                    </EmptyState>
                </div>

                <div v-else-if="cart.isEmpty.value" class="p-4">
                    <EmptyState
                        title="Your bag is empty"
                        description="Add a few beauty favourites to get started."
                        class="gap-4 border-0 px-0 py-4"
                    >
                        <template #icon>
                            <ShoppingBagIcon aria-hidden="true" />
                        </template>
                        <template #actions>
                            <Button
                                :href="productsIndex.url()"
                                @click="cart.closeMiniBag()"
                            >
                                Start shopping
                            </Button>
                        </template>
                    </EmptyState>
                </div>

                <ul
                    v-else
                    class="flex min-h-28 flex-col divide-y divide-border overflow-y-auto px-4"
                    aria-label="Bag items"
                >
                    <li
                        v-for="item in cart.items.value"
                        :key="item.variant_id"
                        :aria-labelledby="`mini-bag-line-${item.variant_id}-name`"
                        :data-variant-id="item.variant_id"
                        class="flex gap-3 py-3"
                    >
                        <ProductThumbnail
                            :image="item.image"
                            :href="productShow.url(item.slug)"
                            class="w-14 self-start"
                            @click="cart.closeMiniBag()"
                        />

                        <div
                            class="flex min-w-0 flex-1 flex-col justify-between gap-2"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 flex-col gap-0.5">
                                    <Link
                                        :id="`mini-bag-line-${item.variant_id}-name`"
                                        :href="productShow.url(item.slug)"
                                        class="font-serif text-sm leading-5 text-ink transition-colors hover:text-accent"
                                        @click="cart.closeMiniBag()"
                                    >
                                        {{ item.name }}
                                    </Link>
                                    <p class="text-xs text-ink-muted">
                                        {{ item.variant_name }}
                                    </p>
                                </div>
                                <IconButton
                                    :label="`Remove ${cartLineLabel(item)} from bag`"
                                    size="sm"
                                    class="-mt-2 -mr-3 size-10 text-ink-muted hover:text-critical"
                                    @click="removeItem(item.variant_id)"
                                >
                                    <Trash2Icon
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </IconButton>
                            </div>
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <QuantityInput
                                    size="sm"
                                    :label="cartLineLabel(item)"
                                    :model-value="item.quantity"
                                    :min="1"
                                    :max="item.available_quantity ?? 99"
                                    @change="
                                        (qty) =>
                                            cart.updateQuantity(
                                                item.variant_id,
                                                qty,
                                            )
                                    "
                                />
                                <p
                                    class="text-sm font-semibold text-ink tabular-nums"
                                >
                                    <span class="sr-only">Line total </span>
                                    {{ item.line_total.formatted }}
                                </p>
                            </div>
                        </div>
                    </li>
                </ul>

                <div
                    v-if="!cart.isEmpty.value"
                    class="flex shrink-0 flex-col gap-3 border-t border-border p-4"
                >
                    <div
                        class="flex items-baseline justify-between gap-4"
                        role="group"
                        aria-label="Subtotal"
                    >
                        <p class="font-serif text-base text-ink">Subtotal</p>
                        <p
                            class="text-base font-semibold text-ink tabular-nums"
                        >
                            {{ cart.subtotal.value.formatted }}
                        </p>
                    </div>
                    <p class="text-xs text-ink-muted">
                        Delivery and offers are applied at checkout.
                    </p>
                    <Button
                        :href="cartIndex.url()"
                        @click="cart.closeMiniBag()"
                    >
                        View bag
                    </Button>
                </div>
            </div>
        </Transition>
    </div>
</template>
