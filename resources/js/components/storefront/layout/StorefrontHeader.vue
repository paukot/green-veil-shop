<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { formatShort } from '@/lib/money';
import { cn } from '@/lib/utils';
import MiniBag from '@/components/storefront/cart/MiniBag.vue';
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
    UserIcon,
    XIcon,
} from '@lucide/vue';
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

// The bag, the menus and search share the space under the header: one at a time.
watch(cart.isMiniBagOpen, (isOpen) => {
    if (isOpen) {
        menus.close();
        searchOpen.value = false;
    }
});
watch([searchOpen, menus.openKey], ([isSearchOpen, openMenu]) => {
    if (isSearchOpen || openMenu) {
        cart.closeMiniBag();
    }
});

const user = computed(() => page.props.auth?.user);
const navigation = computed(() => page.props.navigation || []);
const unreadNotifications = computed(
    () => page.props.notifications?.unread_count ?? 0,
);
const favouritesCount = computed(() =>
    favourites.badgeCount(page.props.favourites?.length),
);
const demo = computed(() => page.props.demo);

const currentPath = computed(() => page.url.split(/[?#]/)[0]);

function isCurrentPage(url: string): boolean {
    return currentPath.value === url;
}

const departmentLinkClass = (isActive: boolean) =>
    cn(
        'flex items-center border-y-2 border-transparent text-ink transition-colors',
        isActive ? 'border-b-accent' : 'hover:border-b-ink-faint',
    );
</script>

<template>
    <aside
        aria-label="Announcement"
        class="border-b border-border bg-surface-raised text-ink-muted print:hidden"
    >
        <!-- One line by default; the full notice opens on request. -->
        <details v-if="demo" class="group text-xs">
            <summary
                class="cursor-pointer list-none [&::-webkit-details-marker]:hidden"
            >
                <Container
                    class="flex min-h-10 items-center justify-between gap-4 py-2"
                >
                    <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-semibold text-accent">Demo shop</span>
                        <span class="hidden sm:inline">
                            Please don’t enter real details.
                        </span>
                        <span>
                            Test card
                            <span
                                class="whitespace-nowrap text-ink tabular-nums"
                            >
                                {{ demo.test_card.number }}
                            </span>
                        </span>
                    </span>
                    <span
                        class="flex shrink-0 items-center gap-1 font-medium text-ink"
                    >
                        <span class="sm:hidden">Details</span>
                        <span class="hidden sm:inline">
                            Admin access and details
                        </span>
                        <ChevronDownIcon
                            class="size-4 transition-transform group-open:rotate-180"
                            aria-hidden="true"
                        />
                    </span>
                </Container>
            </summary>
            <Container class="pb-4">
                <p class="max-w-prose text-sm">
                    <!-- The notice brings its own link colour, which this theme overrides. -->
                    <span
                        class="[&_a]:text-accent! [&_a]:underline [&_a]:underline-offset-4"
                        v-html="demo.notice"
                    />.
                    <template v-if="demo.resets">{{ demo.resets }}.</template>
                </p>
            </Container>
        </details>
        <Container
            v-else
            class="flex min-h-8 items-center justify-center py-2 text-center text-xs"
        >
            <span>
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
        class="sticky top-0 z-40 border-b border-border bg-surface/85 backdrop-blur-md"
    >
        <Container
            class="flex flex-wrap items-stretch justify-between gap-x-2 lg:gap-x-6"
        >
            <!-- Menu and search (small screens) -->
            <div class="flex h-16 flex-1 items-center gap-1 lg:hidden">
                <IconButton
                    label="Menu"
                    class="-ml-3"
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
                    :aria-expanded="searchOpen"
                    @click="toggleSearch"
                >
                    <SearchIcon class="size-6" aria-hidden="true" />
                </IconButton>
            </div>

            <Link
                :href="home.url()"
                prefetch
                class="flex h-16 items-center font-serif text-xl leading-none tracking-tight whitespace-nowrap text-ink sm:text-2xl lg:text-3xl xl:h-18"
                aria-label="Green Veil home"
            >
                Green Veil
            </Link>

            <!--
                Departments (desktop): beside the wordmark when there is room, on a second row
                below that. The menus hang from the sticky header, so nothing here is positioned.
            -->
            <nav
                class="order-last hidden basis-full border-t border-border lg:flex lg:justify-center xl:order-none xl:basis-auto xl:border-t-0"
                aria-label="Primary"
            >
                <ul
                    class="flex h-12 items-stretch gap-6 text-sm xl:h-auto xl:gap-4"
                >
                    <li class="flex">
                        <Link
                            :href="productsIndex.url()"
                            prefetch
                            :aria-current="
                                isCurrentPage(productsIndex.url())
                                    ? 'page'
                                    : undefined
                            "
                            :class="
                                departmentLinkClass(
                                    isCurrentPage(productsIndex.url()),
                                )
                            "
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
                            :aria-current="
                                isCurrentPage(categoryShow.url(cat.slug))
                                    ? 'page'
                                    : undefined
                            "
                            :class="
                                departmentLinkClass(
                                    isCurrentPage(categoryShow.url(cat.slug)),
                                )
                            "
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
                            class="flex w-6 items-center justify-center text-ink-muted hover:text-ink"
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
            </nav>

            <!-- Search, favourites, bag, account -->
            <div
                class="flex h-16 flex-1 items-center justify-end gap-1 lg:flex-none xl:h-18"
            >
                <IconButton
                    label="Search"
                    class="hidden lg:inline-flex"
                    :aria-expanded="searchOpen"
                    @click="toggleSearch"
                >
                    <SearchIcon class="size-6" aria-hidden="true" />
                </IconButton>
                <IconButton
                    label="Wishlist"
                    :href="favouritesIndex.url()"
                    :badge="favouritesCount"
                    :badge-label="`${favouritesCount} saved`"
                    :aria-current="
                        isCurrentPage(favouritesIndex.url())
                            ? 'page'
                            : undefined
                    "
                    :class="
                        cn(
                            'hidden sm:inline-flex',
                            isCurrentPage(favouritesIndex.url()) &&
                                'bg-surface-elevated',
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

                <MiniBag />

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
                                'absolute top-full right-0 z-50 w-64 pt-2 transition-[opacity,visibility]',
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
                                <p class="truncate text-xs text-ink-muted">
                                    {{ user.email }}
                                </p>
                            </div>
                            <Link
                                :href="profile.url()"
                                class="flex h-10 items-center gap-2 rounded-lg px-3 text-sm text-ink transition-colors hover:bg-surface-elevated"
                            >
                                <UserIcon class="size-4" aria-hidden="true" />
                                My account
                            </Link>
                            <Link
                                :href="logout.url()"
                                method="post"
                                as="button"
                                class="flex h-10 w-full items-center gap-2 rounded-lg px-3 text-left text-sm text-critical transition-colors hover:bg-critical-tint"
                            >
                                <LogOutIcon class="size-4" aria-hidden="true" />
                                Sign out
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </Container>

        <!-- Search panel: one instance for every screen size, laid over the page -->
        <div
            v-if="searchOpen"
            id="storefront-search"
            class="absolute inset-x-0 top-full border-y border-border bg-surface-raised py-4 shadow-lg"
        >
            <Container size="narrow">
                <LiveSearchAutocomplete
                    placeholder="Search skincare, makeup, perfumes…"
                    :autofocus="true"
                    @close="closeSearch"
                />
            </Container>
        </div>
    </header>
</template>
