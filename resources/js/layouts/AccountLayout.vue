<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BellIcon,
    FileTextIcon,
    HeartIcon,
    LogOutIcon,
    MapPinIcon,
    UserIcon,
} from '@lucide/vue';
import Container from '@/components/ui/Container.vue';
import { logout } from '@/routes';
import { profile } from '@/routes/account';
import { index as addressesIndex } from '@/routes/account/addresses';
import { index as ordersIndex } from '@/routes/account/orders';
import { index as notificationsIndex } from '@/routes/account/notifications';
import { index as favouritesIndex } from '@/routes/favourites';
import { cn } from '@/lib/utils';

const page = usePage();
const user = computed(() => page.props.auth?.user);

const navigation = computed(() => [
    {
        label: 'Profile',
        href: profile.url(),
        icon: UserIcon,
        active: page.url.startsWith(profile.url()),
    },
    {
        label: 'Addresses',
        href: addressesIndex.url(),
        icon: MapPinIcon,
        active: page.url.startsWith(addressesIndex.url()),
    },
    {
        label: 'Orders',
        href: ordersIndex.url(),
        icon: FileTextIcon,
        active: page.url.startsWith(ordersIndex.url()),
    },
    {
        label: 'Notifications',
        href: notificationsIndex.url(),
        icon: BellIcon,
        active: page.url.startsWith(notificationsIndex.url()),
        badge: page.props.notifications?.unread_count || null,
    },
    {
        label: 'Wishlist',
        href: favouritesIndex.url(),
        icon: HeartIcon,
        active: page.url.startsWith(favouritesIndex.url()),
    },
]);

/** On small screens the menu scrolls sideways; keep the current page's tab in view. */
const menu = ref<HTMLElement | null>(null);

function revealCurrentTab() {
    const tab = menu.value?.querySelector<HTMLElement>('[aria-current]');
    if (menu.value && tab) {
        menu.value.scrollLeft =
            tab.offsetLeft - (menu.value.clientWidth - tab.offsetWidth) / 2;
    }
}

onMounted(revealCurrentTab);
watch(
    () => page.url,
    () => nextTick(revealCurrentTab),
);
</script>

<template>
    <Container class="py-6 lg:py-12 print:p-0">
        <div
            class="grid grid-cols-1 gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-12 print:block"
        >
            <aside
                class="flex min-w-0 flex-col gap-4 self-start lg:sticky lg:top-sticky lg:gap-6 print:hidden"
            >
                <div class="flex min-w-0 flex-col lg:px-4">
                    <p class="font-serif text-xl text-ink">
                        {{
                            user
                                ? `Hello, ${user.name.split(' ')[0]}`
                                : 'My account'
                        }}
                    </p>
                    <p v-if="user" class="truncate text-sm text-ink-muted">
                        {{ user.email }}
                    </p>
                </div>
                <nav
                    ref="menu"
                    aria-label="Account"
                    class="relative -mx-5 scrollbar-none flex gap-2 overflow-x-auto px-5 sm:mx-0 sm:px-0 lg:flex-col lg:gap-1"
                >
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="item.active ? 'page' : undefined"
                        :class="
                            cn(
                                'flex h-12 shrink-0 items-center gap-3 rounded-lg px-4 text-sm whitespace-nowrap transition-colors',
                                item.active
                                    ? 'bg-surface-elevated font-medium text-ink'
                                    : 'text-ink-muted hover:bg-surface-elevated hover:text-ink',
                            )
                        "
                    >
                        <component
                            :is="item.icon"
                            :class="cn('size-4', item.active && 'text-accent')"
                            aria-hidden="true"
                        />
                        {{ item.label }}
                        <span
                            v-if="'badge' in item && item.badge"
                            class="ml-auto rounded-md bg-accent px-2 py-0.5 text-xs font-semibold text-on-accent tabular-nums"
                        >
                            {{ item.badge }}
                            <span class="sr-only">unread</span>
                        </span>
                    </Link>
                    <Link
                        :href="logout.url()"
                        method="post"
                        as="button"
                        class="flex h-12 shrink-0 items-center gap-3 rounded-lg px-4 text-left text-sm whitespace-nowrap text-ink-muted transition-colors hover:bg-critical-tint hover:text-critical"
                    >
                        <LogOutIcon class="size-4" aria-hidden="true" />
                        Sign out
                    </Link>
                </nav>
            </aside>

            <div class="min-w-0">
                <slot />
            </div>
        </div>
    </Container>
</template>
