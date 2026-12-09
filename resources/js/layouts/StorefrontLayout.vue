<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import StorefrontHeader from '@/components/storefront/layout/StorefrontHeader.vue';
import StorefrontFooter from '@/components/storefront/layout/StorefrontFooter.vue';
import ToastNotification from '@/components/storefront/layout/ToastNotification.vue';
import MobileNavigationDrawer from '@/components/storefront/MobileNavigationDrawer.vue';
import MiniCartDrawer from '@/components/storefront/cart/MiniCartDrawer.vue';
import type { SharedProps } from '@/types/storefront';
import { useCart } from '@/composables/useCart';
import { useFavourites } from '@/composables/useFavourites';
import { configureMoney } from '@/lib/money';

const page = usePage<SharedProps>();

// Before anything renders, so amounts computed in the browser match the server's formatting.
configureMoney(page.props.shop ?? {});
const mobileMenuOpen = ref(false);
const isHydrated = ref(false);
const cart = useCart();
const favourites = useFavourites();

/** Read out after each move to another page, which a screen reader would not otherwise notice. */
const pageAnnouncement = ref('');
let currentPath = '';
let stopListening: (() => void) | null = null;

/**
 * A client-side visit swaps the page without a load, so focus would stay on the link that was
 * clicked (often gone) and nothing tells a screen reader the page changed. On a move to a new
 * path, focus the main region and announce the new title. Visits that stay on the same path
 * (filters, sorting, pages of results, lazy sections) leave focus where the shopper is.
 */
function onNavigate(url: string): void {
    const path = new URL(url, window.location.origin).pathname;

    if (path === currentPath) {
        return;
    }

    currentPath = path;

    // After the head manager has written the new <title>.
    requestAnimationFrame(() => {
        document.getElementById('main-content')?.focus({ preventScroll: true });
        pageAnnouncement.value = document.title;
    });
}

onBeforeUnmount(() => stopListening?.());

onMounted(() => {
    isHydrated.value = true;
    currentPath = window.location.pathname;
    stopListening = router.on('navigate', (event) =>
        onNavigate(event.detail.page.url),
    );

    // Items saved in this browser are ready immediately; marking the cart initialised lets
    // the mini bag show them on every page, not only on the bag and checkout pages (which
    // initialise first with their full server payload, so this call is then a no-op).
    cart.initFromServer([]);

    if (page.props.favourites) {
        favourites.initFromServer(page.props.favourites);
    }
});

const user = computed(() => page.props.auth?.user);
const navigation = computed(() => page.props.navigation || []);
const cartCount = computed(() => cart.badgeCount(page.props.cart?.count));
const favouritesCount = computed(() =>
    favourites.badgeCount(page.props.favourites?.length),
);
</script>

<template>
    <div
        :data-hydrated="isHydrated"
        class="flex min-h-screen flex-col bg-surface font-sans text-ink selection:bg-rose-200 selection:text-rose-900"
    >
        <!-- Skip to Main Content Link for Screen Readers & Keyboard Navigation -->
        <a
            href="#main-content"
            class="sr-only z-50 rounded-full bg-rose-900 px-6 py-3 text-xs font-semibold tracking-wider text-cream-50 uppercase shadow-lg focus:not-sr-only focus:fixed focus:top-4 focus:left-4"
        >
            Skip to main content
        </a>

        <!-- Main Header & Announcement Bar -->
        <StorefrontHeader
            v-model:mobile-menu-open="mobileMenuOpen"
            class="print:hidden"
        />

        <!-- Mobile Navigation Drawer -->
        <MobileNavigationDrawer
            v-model:open="mobileMenuOpen"
            :navigation="navigation"
            :user="user"
            :cart-count="cartCount"
            :favourites-count="favouritesCount"
            class="print:hidden"
        />

        <p
            class="sr-only"
            role="status"
            aria-label="Page changes"
            aria-live="polite"
            aria-atomic="true"
        >
            {{ pageAnnouncement }}
        </p>

        <!-- Flash Toast Notification -->
        <ToastNotification class="print:hidden" />

        <!-- Mini-Cart Slideout Drawer -->
        <MiniCartDrawer class="print:hidden" />

        <!-- Main Content Slot -->
        <main
            id="main-content"
            tabindex="-1"
            class="grow outline-none print:p-0"
        >
            <slot />
        </main>

        <!-- Storefront Footer -->
        <StorefrontFooter class="print:hidden" />
    </div>
</template>
