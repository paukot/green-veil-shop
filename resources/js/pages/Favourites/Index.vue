<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import Container from '@/components/ui/Container.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Section from '@/components/ui/Section.vue';
import { computed, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import WishlistContent from '@/components/storefront/WishlistContent.vue';
import type { CustomerUser, ProductCardData } from '@/types/storefront';
import { useFavourites } from '@/composables/useFavourites';
import { usePageLoading } from '@/composables/usePageLoading';

const { isLoading } = usePageLoading();
const page = usePage<{ auth: { user: CustomerUser | null } }>();
const user = computed(() => page.props.auth?.user);

const props = defineProps<{
    products: ProductCardData[];
}>();

const favourites = useFavourites();

/** True while a product saved moments ago is still on its way to the server and back. */
const isCatchingUp = ref(false);

/**
 * Favourites reach the server through a debounced sync, so a shopper who saves a product and
 * comes straight here can get a page rendered without it. Send what is pending, then ask again.
 */
async function catchUpWithBrowser() {
    const rendered = new Set(props.products.map((p) => p.id));

    if (favourites.productIds.value.every((id) => rendered.has(id))) {
        return;
    }

    isCatchingUp.value = true;

    if ((await favourites.flushSync()) === null) {
        isCatchingUp.value = false;
        return;
    }

    router.reload({
        only: ['products'],
        onFinish: () => {
            isCatchingUp.value = false;
        },
    });
}

onMounted(() => {
    favourites.initFromServer(props.products.map((p) => p.id));
    void catchUpWithBrowser();
});

const isWaiting = computed(
    () =>
        isLoading.value ||
        isCatchingUp.value ||
        !favourites.isInitialized.value,
);

const displayedProducts = computed(() => {
    return props.products.filter((p) => favourites.isFavourited(p.id));
});
</script>

<template>
    <template v-if="user">
        <SeoHead title="Wishlist" noindex />

        <section class="flex flex-col gap-6" aria-labelledby="wishlist-heading">
            <PageHeader
                title="Saved"
                heading-id="wishlist-heading"
                description="Your favourite formulas, in one place."
            />
            <WishlistContent
                :products="displayedProducts"
                :loading="isWaiting"
                empty-title="Nothing saved yet"
            />
        </section>
    </template>

    <template v-else>
        <SeoHead title="Your Wishlist" noindex />

        <Section
            spacing="none"
            class="border-b border-border py-8 lg:py-12"
            aria-labelledby="wishlist-heading"
        >
            <div class="flex flex-col gap-4">
                <h1
                    id="wishlist-heading"
                    class="font-serif text-4xl tracking-tight text-ink lg:text-5xl"
                >
                    Saved for later
                </h1>
                <p class="max-w-prose text-base text-pretty text-ink-muted">
                    Your favourite formulas, in one place. Sign in to keep them
                    across devices.
                </p>
            </div>
        </Section>

        <Container class="py-6 lg:py-8">
            <WishlistContent
                :products="displayedProducts"
                :loading="isWaiting"
                :show-browse-link="true"
                empty-title="Your wishlist is empty"
            />
        </Container>
    </template>
</template>
