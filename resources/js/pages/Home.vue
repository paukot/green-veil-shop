<script setup lang="ts">
import { computed } from 'vue';
import { usePage, WhenVisible } from '@inertiajs/vue3';
import SeoHead from '@/components/storefront/SeoHead';
import { organizationJsonLd, websiteJsonLd } from '@/lib/seo';
import { formatShort } from '@/lib/money';
import {
    ArrowRightIcon,
    SparklesIcon,
    RabbitIcon,
    RecycleIcon,
    TruckIcon,
} from '@lucide/vue';
import CategoryCard from '@/components/storefront/CategoryCard.vue';
import HeroSlider from '@/components/storefront/HeroSlider.vue';
import ProductGrid from '@/components/storefront/ProductGrid.vue';
import PromoBanner from '@/components/storefront/PromoBanner.vue';
import ProductGridSkeleton from '@/components/storefront/skeletons/ProductGridSkeleton.vue';
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Section from '@/components/ui/Section.vue';
import type { HomePageProps, SharedProps } from '@/types/storefront';
import { index as productsIndex } from '@/routes/products';
import { resolveStorageUrl, showPlaceholderOnError } from '@/lib/utils';

const props = defineProps<HomePageProps>();

const page = usePage<SharedProps>();
const jsonLd = computed(() => [
    organizationJsonLd(page.props.name, page.props.app_url),
    websiteJsonLd(page.props.name, page.props.app_url),
]);
const freeShippingThreshold = computed(
    () => page.props.cart?.free_shipping_threshold ?? null,
);

const pillars = computed(() => [
    {
        icon: SparklesIcon,
        title: 'Skin-first formulas',
        description: 'Proven actives chosen for visible results',
    },
    {
        icon: RabbitIcon,
        title: 'Cruelty free',
        description: 'Never tested on animals, ever',
    },
    {
        icon: RecycleIcon,
        title: 'Sustainably made',
        description: 'Recyclable glass and refillable jars',
    },
    {
        icon: TruckIcon,
        title: freeShippingThreshold.value
            ? 'Free delivery'
            : 'Tracked delivery',
        description: freeShippingThreshold.value
            ? `On every order over ${formatShort(freeShippingThreshold.value)}`
            : 'Dispatched in recyclable packaging',
    },
]);

/** The brand story borrows a department photo so it always has a local image. */
const storyImage = computed(() =>
    resolveStorageUrl(
        props.featuredCategories.find((category) => category.image)?.image,
    ),
);
</script>

<template>
    <SeoHead
        title="Skincare, Makeup & Beauty Essentials"
        description="Discover skincare, makeup and fragrance from the brands you love, chosen for visible results and a daily beauty ritual."
        :image="heroSlides[0]?.image"
        :json-ld="jsonLd"
    />

    <h1 class="sr-only">Green Veil: skincare, makeup and beauty essentials</h1>

    <HeroSlider :slides="heroSlides" />

    <!-- Pillars -->
    <section aria-label="Our promise" class="border-y border-border">
        <Container>
            <ul
                class="grid grid-cols-1 gap-6 py-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-8"
            >
                <li
                    v-for="pillar in pillars"
                    :key="pillar.title"
                    class="flex items-center gap-4"
                >
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-800"
                    >
                        <component
                            :is="pillar.icon"
                            class="size-6"
                            aria-hidden="true"
                        />
                    </span>
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-semibold text-ink">
                            {{ pillar.title }}
                        </p>
                        <p class="text-xs text-ink-muted">
                            {{ pillar.description }}
                        </p>
                    </div>
                </li>
            </ul>
        </Container>
    </section>

    <!-- Departments -->
    <Section
        v-if="featuredCategories.length > 0"
        aria-labelledby="home-departments-heading"
    >
        <div class="flex flex-col gap-8 lg:gap-12">
            <PageHeader
                level="section"
                heading-id="home-departments-heading"
                eyebrow="Departments"
                title="Shop by ritual"
                description="From morning cleansers to evening fragrance, find the step your routine is missing."
            >
                <template #actions>
                    <Button :href="productsIndex.url()" variant="link">
                        View all<span class="sr-only"> products</span>
                        <template #trailing>
                            <ArrowRightIcon class="size-4" aria-hidden="true" />
                        </template>
                    </Button>
                </template>
            </PageHeader>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 lg:gap-6">
                <CategoryCard
                    v-for="category in featuredCategories"
                    :key="category.id"
                    :category="category"
                />
            </div>
        </div>
    </Section>

    <PromoBanner :promotions="promotions" />

    <!-- Bestsellers -->
    <Section aria-labelledby="home-bestsellers-heading">
        <div class="flex flex-col gap-8 lg:gap-12">
            <PageHeader
                level="section"
                heading-id="home-bestsellers-heading"
                eyebrow="Bestsellers"
                title="Loved by our community"
                description="The formulas customers come back for, season after season."
            >
                <template #actions>
                    <Button :href="productsIndex.url()" variant="link">
                        Shop all<span class="sr-only"> products</span>
                        <template #trailing>
                            <ArrowRightIcon class="size-4" aria-hidden="true" />
                        </template>
                    </Button>
                </template>
            </PageHeader>
            <WhenVisible data="featuredProducts">
                <template #fallback>
                    <ProductGridSkeleton :count="8" />
                </template>
                <ProductGrid
                    v-if="featuredProducts"
                    :products="featuredProducts"
                    label="Bestsellers"
                />
            </WhenVisible>
        </div>
    </Section>

    <!-- Brand story -->
    <Section tone="dark" spacing="none" aria-label="Brand story">
        <div
            class="grid items-center gap-8 py-16 lg:grid-cols-2 lg:gap-16 lg:py-24"
        >
            <div
                class="aspect-[4/3] overflow-hidden rounded-2xl bg-rose-900 lg:aspect-square"
            >
                <img
                    v-if="storyImage"
                    :src="storyImage"
                    alt=""
                    class="size-full object-cover"
                    loading="lazy"
                    @error="showPlaceholderOnError"
                />
            </div>
            <div class="flex flex-col gap-6">
                <p
                    class="text-xs font-semibold tracking-widest text-rose-300 uppercase"
                >
                    Our philosophy
                </p>
                <h2
                    class="font-serif text-4xl tracking-tight text-balance text-cream-50 lg:text-6xl"
                >
                    Glow, refined.
                    <em class="text-rose-300">Beauty, simplified.</em>
                </h2>
                <p class="max-w-lg text-base text-cream-200">
                    Every Green Veil pick is chosen for results you can see. We
                    bring together dermatologist-loved skincare, runway-ready
                    makeup and signature fragrances to support your skin and
                    your confidence, one ritual at a time.
                </p>
                <div>
                    <Button
                        :href="productsIndex.url()"
                        variant="secondary"
                        size="lg"
                    >
                        Explore the collection
                    </Button>
                </div>
            </div>
        </div>
    </Section>
</template>
