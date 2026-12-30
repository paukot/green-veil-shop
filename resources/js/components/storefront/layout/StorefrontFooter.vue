<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types/storefront';
import { index as productsIndex } from '@/routes/products';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import { index as cartIndex } from '@/routes/cart';
import { index as favouritesIndex } from '@/routes/favourites';
import { profile } from '@/routes/account';
import { index as ordersIndex } from '@/routes/account/orders';
import { home, login } from '@/routes';
import { formatShort } from '@/lib/money';
import Container from '@/components/ui/Container.vue';

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth?.user);
const freeShippingThreshold = computed(
    () => page.props.cart?.free_shipping_threshold ?? null,
);
const currentYear = new Date().getFullYear();

const linkGroups = computed(() => [
    {
        label: 'Shop',
        prefetch: true,
        links: [
            { label: 'All products', href: productsIndex.url() },
            ...(page.props.navigation || []).map((category) => ({
                label: category.name,
                href: categoryShow.url(category.slug),
            })),
        ],
    },
    {
        label: 'Customer care',
        // Prefetching the orders page as a guest would make it the page they land on after signing in.
        prefetch: false,
        links: [
            { label: 'Track order', href: ordersIndex.url() },
            { label: 'Shopping bag', href: cartIndex.url() },
            { label: 'Wishlist', href: favouritesIndex.url() },
            user.value
                ? { label: 'My account', href: profile.url() }
                : { label: 'Sign in', href: login.url() },
        ],
    },
]);
</script>

<template>
    <footer
        class="mt-16 overflow-hidden border-t border-border bg-surface-raised text-ink"
    >
        <Container class="flex flex-col gap-8 pt-12 pb-10 lg:pt-16">
            <div
                class="flex flex-col gap-8 lg:flex-row lg:items-start lg:justify-between lg:gap-16"
            >
                <Link
                    :href="home.url()"
                    class="font-serif text-3xl leading-none tracking-tight whitespace-nowrap text-ink"
                >
                    Green Veil
                </Link>

                <nav
                    class="grid grid-cols-2 gap-x-6 gap-y-4 sm:flex sm:flex-col lg:items-end"
                    aria-label="Footer"
                >
                    <ul
                        v-for="group in linkGroups"
                        :key="group.label"
                        :aria-label="group.label"
                        class="flex flex-col gap-x-6 text-sm sm:flex-row sm:flex-wrap"
                    >
                        <li v-for="link in group.links" :key="link.label">
                            <Link
                                :href="link.href"
                                :prefetch="group.prefetch"
                                class="inline-flex h-10 items-center text-ink-muted transition-colors hover:text-ink sm:h-8"
                            >
                                {{ link.label }}
                            </Link>
                        </li>
                    </ul>
                </nav>
            </div>

            <div
                class="flex flex-col gap-2 border-t border-border pt-6 text-xs text-ink-muted sm:flex-row sm:items-center sm:justify-between"
            >
                <p>
                    © {{ currentYear }} Green Veil Cosmetics. All rights
                    reserved.
                </p>
                <p v-if="freeShippingThreshold">
                    Free delivery over
                    {{ formatShort(freeShippingThreshold) }}
                </p>
            </div>
        </Container>

        <!-- Decoration: the wordmark across the full width, cut off by the page edge. -->
        <svg
            viewBox="0 0 1000 150"
            class="block w-full fill-surface-elevated"
            aria-hidden="true"
        >
            <text
                x="500"
                y="172"
                text-anchor="middle"
                textLength="984"
                lengthAdjust="spacingAndGlyphs"
                class="font-serif text-[210px]"
            >
                Green Veil
            </text>
        </svg>
    </footer>
</template>
