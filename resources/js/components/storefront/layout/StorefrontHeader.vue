<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { formatShort } from '@/lib/money';
import { cn } from '@/lib/utils';
import MegaMenuDropdown from '@/components/storefront/layout/MegaMenuDropdown.vue';
import LiveSearchAutocomplete from '@/components/storefront/layout/LiveSearchAutocomplete.vue';
import type { SharedProps } from '@/types/storefront';
import { home, login, logout } from '@/routes';
import { index as productsIndex } from '@/routes/products';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import { index as favouritesIndex } from '@/routes/favourites';
import { profile } from '@/routes/account';
import { index as notificationsIndex } from '@/routes/account/notifications';

import { useCart } from '@/composables/useCart';
import { useDisclosureGroup } from '@/composables/useDisclosureGroup';
import { useFavourites } from '@/composables/useFavourites';
import {
    BellIcon,
    ChevronDownIcon,
    HeartIcon,
    LogOutIcon,
    MenuIcon,
    SearchIcon,
    ShoppingBagIcon,
    UserIcon,
    XIcon,
} from '@lucide/vue';
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';
import IconButton from '@/components/ui/IconButton.vue';

defineOptions({
    inheritAttrs: false,
});

const mobileMenuOpen = defineModel<boolean>('mobileMenuOpen', {
    default: false,
});

const page = usePage<SharedProps>();
const freeShippingThreshold = computed(
    () => page.props.cart?.free_shipping_threshold ?? null,
);
const searchOpen = ref(false);
const headerRef = ref<HTMLElement | null>(null);
const menus = useDisclosureGroup(headerRef);

/** The button that opened search, so closing it (Escape, a pick) hands focus back there. */
let searchTrigger: HTMLElement | null = null;

function toggleSearch(event: Event) {
    searchTrigger =
        event.currentTarget instanceof HTMLElement ? event.currentTarget : null;
    searchOpen.value = !searchOpen.value;
}

async function closeSearch() {
    searchOpen.value = false;
    await nextTick();

    // A pick navigates away and focus moves to the new page; Escape stays here.
    if (document.activeElement === document.body) {
        searchTrigger?.focus();
    }
}
const cart = useCart();
const favourites = useFavourites();

const user = computed(() => page.props.auth?.user);
const navigation = computed(() => page.props.navigation || []);
const cartCount = computed(() => cart.badgeCount(page.props.cart?.count));
const unreadNotifications = computed(
    () => page.props.notifications?.unread_count ?? 0,
);
const favouritesCount = computed(() =>
    favourites.badgeCount(page.props.favourites?.length),
);
const demo = computed(() => page.props.demo);

const isFavouritesPage = computed(() =>
    page.url.startsWith(favouritesIndex.url()),
);
</script>

<template>
    <aside
        aria-label="Announcement"
        :class="
            demo ? 'bg-clay-800 text-clay-50' : 'bg-rose-950 text-cream-100'
        "
    >
        <Container
            class="flex min-h-8 items-center justify-center gap-2 py-2 text-center text-xs"
        >
            <template v-if="demo">
                <span
                    class="inline-flex h-6 shrink-0 items-center rounded-full bg-clay-950/40 px-2 font-semibold tracking-wider uppercase"
                >
                    Demo
                </span>
                <span class="px-6 lg:px-12">
                    <span v-html="demo.notice" />
                    <span class="hidden md:inline">
                        Test card {{ demo.test_card.number }}.
                        <template v-if="demo.resets"
                            >{{ demo.resets }}.</template
                        >
                    </span>
                </span>
            </template>
            <span v-else>
                Skincare, makeup & fragrance<template
                    v-if="freeShippingThreshold"
                >
                    · Complimentary delivery over
                    {{ formatShort(freeShippingThreshold) }}</template
                >
            </span>
        </Container>
    </aside>

    <header
        ref="headerRef"
        v-bind="$attrs"
        class="sticky top-0 z-40 border-b border-border bg-surface/95 backdrop-blur-md"
    >
        <Container
            class="grid h-16 grid-cols-[1fr_auto_1fr] items-center gap-2 lg:h-24"
        >
            <!-- Left: menu and search -->
            <div class="flex items-center gap-2">
                <IconButton
                    label="Menu"
                    class="-ml-3 lg:hidden"
                    aria-haspopup="dialog"
                    :aria-expanded="mobileMenuOpen"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <XIcon
                        v-if="mobileMenuOpen"
                        class="size-6"
                        aria-hidden="true"
                    />
                    <MenuIcon v-else class="size-6" aria-hidden="true" />
                </IconButton>
                <IconButton
                    label="Search"
                    class="lg:hidden"
                    :aria-expanded="searchOpen"
                    @click="toggleSearch"
                >
                    <SearchIcon class="size-6" aria-hidden="true" />
                </IconButton>
                <Button
                    variant="ghost"
                    size="sm"
                    class="-ml-4 hidden lg:inline-flex"
                    :aria-expanded="searchOpen"
                    @click="toggleSearch"
                >
                    <template #icon>
                        <SearchIcon class="size-4" aria-hidden="true" />
                    </template>
                    Search
                </Button>
            </div>

            <!-- Centre: wordmark -->
            <Link
                :href="home.url()"
                prefetch
                class="flex flex-col items-center gap-1 text-center"
                aria-label="Green Veil home"
            >
                <span
                    class="font-serif text-2xl leading-none tracking-tight text-rose-950 lg:text-4xl"
                >
                    Green Veil
                </span>
                <span
                    class="hidden text-xs tracking-widest text-ink-subtle uppercase lg:block"
                >
                    Beauty & Skincare
                </span>
            </Link>

            <!-- Right: favourites, bag, account -->
            <div class="flex items-center justify-end gap-2">
                <IconButton
                    label="Wishlist"
                    :href="favouritesIndex.url()"
                    :badge="favouritesCount"
                    :badge-label="`${favouritesCount} saved`"
                    :aria-current="isFavouritesPage ? 'page' : undefined"
                    :class="
                        cn(
                            'hidden sm:inline-flex',
                            isFavouritesPage && 'bg-surface-sunken',
                        )
                    "
                >
                    <HeartIcon class="size-6" aria-hidden="true" />
                </IconButton>

                <IconButton
                    v-if="user"
                    :label="
                        unreadNotifications > 0
                            ? `Notifications, ${unreadNotifications} unread`
                            : 'Notifications'
                    "
                    :href="notificationsIndex.url()"
                    :badge="unreadNotifications || undefined"
                    :badge-label="`${unreadNotifications} unread`"
                    class="hidden sm:inline-flex"
                >
                    <BellIcon class="size-6" aria-hidden="true" />
                </IconButton>

                <IconButton
                    label="Shopping bag"
                    :badge="cartCount"
                    :badge-label="`${cartCount} ${cartCount === 1 ? 'item' : 'items'}`"
                    @click="cart.openDrawer()"
                >
                    <ShoppingBagIcon class="size-6" aria-hidden="true" />
                </IconButton>

                <div
                    class="group relative -mr-3"
                    @pointerenter="menus.allowHover"
                >
                    <!-- Guests go straight to sign in; signed-in shoppers get a small menu. -->
                    <IconButton
                        v-if="!user"
                        label="Sign in"
                        :href="login.url()"
                    >
                        <UserIcon class="size-6" aria-hidden="true" />
                    </IconButton>
                    <IconButton
                        v-else
                        label="Your account"
                        :aria-expanded="menus.isOpen('account')"
                        aria-controls="account-menu"
                        @click="menus.toggle('account', $event)"
                    >
                        <UserIcon class="size-6" aria-hidden="true" />
                    </IconButton>

                    <div
                        v-if="user"
                        id="account-menu"
                        role="group"
                        aria-label="Account menu"
                        :class="
                            cn(
                                'absolute top-full right-0 z-50 w-64 pt-2 transition-[opacity,visibility] duration-150',
                                menus.isOpen('account')
                                    ? 'visible opacity-100'
                                    : 'invisible opacity-0',
                                !menus.isOpen('account') &&
                                    !menus.isHoverDismissed.value &&
                                    'group-hover:visible group-hover:opacity-100',
                            )
                        "
                    >
                        <div
                            class="flex flex-col gap-1 rounded-lg border border-border bg-surface-raised p-2 shadow-lg"
                        >
                            <div
                                class="flex flex-col gap-1 border-b border-border px-3 pt-2 pb-3"
                            >
                                <p
                                    class="truncate text-sm font-medium text-ink"
                                >
                                    {{ user.name }}
                                </p>
                                <p class="truncate text-xs text-ink-subtle">
                                    {{ user.email }}
                                </p>
                            </div>
                            <Link
                                :href="profile.url()"
                                class="flex h-8 items-center gap-2 rounded-lg px-3 text-sm text-ink transition-colors hover:bg-surface-sunken"
                            >
                                <UserIcon class="size-4" aria-hidden="true" />
                                My account
                            </Link>
                            <Link
                                :href="logout.url()"
                                method="post"
                                as="button"
                                class="flex h-8 w-full items-center gap-2 rounded-lg px-3 text-left text-sm text-danger-600 transition-colors hover:bg-danger-50"
                            >
                                <LogOutIcon class="size-4" aria-hidden="true" />
                                Sign out
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </Container>

        <!-- Search panel: one instance for every screen size -->
        <div
            v-if="searchOpen"
            id="storefront-search"
            class="border-t border-border py-4"
        >
            <Container size="narrow">
                <LiveSearchAutocomplete
                    placeholder="Search skincare, makeup, perfumes…"
                    :autofocus="true"
                    @close="closeSearch"
                />
            </Container>
        </div>

        <!-- Department navigation (desktop) -->
        <nav
            class="relative hidden border-t border-border lg:block"
            aria-label="Primary"
        >
            <Container>
                <ul
                    class="flex h-12 items-stretch justify-center gap-8 text-sm"
                >
                    <li class="flex">
                        <Link
                            :href="productsIndex.url()"
                            prefetch
                            class="flex items-center border-b-2 border-transparent text-ink transition-colors hover:border-ink"
                        >
                            All products
                        </Link>
                    </li>
                    <li
                        v-for="cat in navigation"
                        :key="cat.id"
                        class="group flex"
                        @pointerenter="menus.allowHover"
                    >
                        <Link
                            :href="categoryShow.url(cat.slug)"
                            prefetch
                            class="flex items-center border-b-2 border-transparent text-ink transition-colors group-hover:border-ink"
                        >
                            {{ cat.name }}
                        </Link>
                        <!--
                            The department name links to its page; this button opens its menu for
                            keyboard and touch users (the mouse opens it on hover).
                        -->
                        <button
                            v-if="cat.children && cat.children.length > 0"
                            type="button"
                            :aria-label="`${cat.name} menu`"
                            :aria-expanded="
                                menus.isOpen(`department-${cat.id}`)
                            "
                            :aria-controls="`department-menu-${cat.id}`"
                            class="flex w-6 items-center justify-center text-ink-subtle hover:text-ink"
                            @click="
                                menus.toggle(`department-${cat.id}`, $event)
                            "
                        >
                            <ChevronDownIcon
                                :class="
                                    cn(
                                        'size-4 transition-transform duration-200 group-hover:rotate-180',
                                        menus.isOpen(`department-${cat.id}`) &&
                                            'rotate-180',
                                    )
                                "
                                aria-hidden="true"
                            />
                        </button>

                        <MegaMenuDropdown
                            v-if="cat.children && cat.children.length > 0"
                            :id="`department-menu-${cat.id}`"
                            :category="cat"
                            :open="menus.isOpen(`department-${cat.id}`)"
                            :hover-dismissed="menus.isHoverDismissed.value"
                        />
                    </li>
                </ul>
            </Container>
        </nav>
    </header>
</template>
