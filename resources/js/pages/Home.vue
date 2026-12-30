<script setup lang="ts">
import { computed } from 'vue';
import { usePage, WhenVisible } from '@inertiajs/vue3';
import SeoHead from '@/components/storefront/SeoHead';
import { organizationJsonLd, websiteJsonLd } from '@/lib/seo';
import { formatShort } from '@/lib/money';
import { ArrowRightIcon } from '@lucide/vue';
import CategoryCard from '@/components/storefront/CategoryCard.vue';
import HeroSlider from '@/components/storefront/HeroSlider.vue';
import HomeHero from '@/components/storefront/HomeHero.vue';
import ProductGrid from '@/components/storefront/ProductGrid.vue';
import PromoBanner from '@/components/storefront/PromoBanner.vue';
import ProductGridSkeleton from '@/components/storefront/skeletons/ProductGridSkeleton.vue';
import Button from '@/components/ui/Button.vue';
import Section from '@/components/ui/Section.vue';
import SectionHeading from '@/components/ui/SectionHeading.vue';
import type { HomePageProps, SharedProps } from '@/types/storefront';
import { index as productsIndex } from '@/routes/products';

const props = defineProps<HomePageProps>();

const page = usePage<SharedProps>();
const jsonLd = computed(() => [
    organizationJsonLd(page.props.name, page.props.app_url),
    websiteJsonLd(page.props.name, page.props.app_url),
]);
const freeShippingThreshold = computed(
    () => page.props.cart?.free_shipping_threshold ?? null,
);

/** The slideshow further down opens on the first slide, so the hero takes the second when there is one. */
const heroPhoto = computed(() => props.heroSlides[1] ?? props.heroSlides[0]);

/** Six fill two even rows of three; phones show the same six in pairs. */
const homeProducts = computed(() => props.featuredProducts?.slice(0, 6));

/** Only things the shop can show for itself: what product pages hold, and the delivery settings. */
const brandNotes = computed(() => [
    {
        title: 'What’s inside',
        text: 'Product pages list the ingredients, and the skin or hair types a formula is made for.',
    },
    {
        title: 'How to use it',
        text: 'You’ll also find directions, warnings and how long a product keeps once it’s open.',
    },
    {
        title: 'Getting it to you',
        text: freeShippingThreshold.value
            ? `Delivery is free over ${formatShort(freeShippingThreshold.value)}. For smaller orders, you see the price before you pay.`
            : 'You see every delivery option and its price before you pay.',
    },
]);
</script>

<template>
    <SeoHead
        title="Skincare, Makeup & Fragrance"
        description="Skincare, makeup, hair care, body care and fragrance from Green Veil and other brands. See ingredients, directions and delivery prices before you order."
        :image="heroSlides[0]?.image"
        :json-ld="jsonLd"
    />

    <HomeHero :photo="heroPhoto" />

    <Section spacing="sm" aria-labelledby="home-featured-heading">
        <div class="flex flex-col gap-8">
            <SectionHeading
                heading-id="home-featured-heading"
                title="Featured products"
            >
                <template #actions>
                    <Button :href="productsIndex.url()" variant="link">
                        Shop all<span class="sr-only"> products</span>
                        <template #trailing>
                            <ArrowRightIcon class="size-4" aria-hidden="true" />
                        </template>
                    </Button>
                </template>
            </SectionHeading>
            <WhenVisible data="featuredProducts" :buffer="400">
                <template #fallback>
                    <ProductGridSkeleton :count="6" :columns="3" />
                </template>
                <ProductGrid
                    v-if="homeProducts"
                    :products="homeProducts"
                    :columns="3"
                    label="Featured products"
                />
            </WhenVisible>
        </div>
    </Section>

    <Section
        v-if="featuredCategories.length > 0"
        spacing="sm"
        aria-labelledby="home-departments-heading"
    >
        <div class="flex flex-col gap-8">
            <SectionHeading
                heading-id="home-departments-heading"
                title="Shop by category"
            />
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-3 lg:gap-6">
                <CategoryCard
                    v-for="category in featuredCategories"
                    :key="category.id"
                    :category="category"
                />
            </div>
        </div>
    </Section>

    <HeroSlider :slides="heroSlides" />

    <PromoBanner :promotions="promotions" />

    <!-- The negative margin takes back the footer's gap, so the column lines reach it. -->
    <Section
        spacing="none"
        class="-mb-16 border-t border-border"
        aria-label="About our products"
    >
        <ul
            class="divide-y divide-border md:grid md:grid-cols-3 md:divide-x md:divide-y-0"
        >
            <li
                v-for="note in brandNotes"
                :key="note.title"
                class="flex flex-col gap-3 py-8 md:px-8 md:py-16 md:first:pl-0 md:last:pr-0"
            >
                <h2 class="font-serif text-xl text-ink">{{ note.title }}</h2>
                <p class="text-sm text-pretty text-ink-muted">
                    {{ note.text }}
                </p>
            </li>
        </ul>
    </Section>
</template>
