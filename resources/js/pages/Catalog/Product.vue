<script setup lang="ts">
import { computed, ref } from 'vue';
import { useTimedFlag } from '@/composables/useTimedFlag';
import { Link, usePage, WhenVisible } from '@inertiajs/vue3';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import Breadcrumbs from '@/components/storefront/Breadcrumbs.vue';
import SeoHead from '@/components/storefront/SeoHead';
import MobileBuyBar from '@/components/storefront/product/MobileBuyBar.vue';
import ProductBenefitsBadges from '@/components/storefront/product/ProductBenefitsBadges.vue';
import ProductDisclosureTabs from '@/components/storefront/product/ProductDisclosureTabs.vue';
import ProductGallery from '@/components/storefront/product/ProductGallery.vue';
import ProductPurchasePanel from '@/components/storefront/product/ProductPurchasePanel.vue';
import ProductVariantSelector from '@/components/storefront/product/ProductVariantSelector.vue';
import ProductReviews from '@/components/storefront/reviews/ProductReviews.vue';
import ProductGrid from '@/components/storefront/ProductGrid.vue';
import ProductGridSkeleton from '@/components/storefront/skeletons/ProductGridSkeleton.vue';
import { toCartLine, useCart } from '@/composables/useCart';
import { useProductVariant } from '@/composables/useProductVariant';
import { formatDiscount } from '@/lib/formatters';
import { formatShort } from '@/lib/money';
import { breadcrumbJsonLd, productJsonLd } from '@/lib/seo';
import { index as productsIndex } from '@/routes/products';
import type { ProductDetailPageProps, SharedProps } from '@/types/storefront';
import { SparklesIcon, RabbitIcon, RecycleIcon, TruckIcon } from '@lucide/vue';
import Badge from '@/components/ui/Badge.vue';
import Container from '@/components/ui/Container.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Price from '@/components/ui/Price.vue';
import Section from '@/components/ui/Section.vue';
import StarRating from '@/components/ui/StarRating.vue';

const props = defineProps<ProductDetailPageProps>();

const page = usePage<SharedProps>();
const freeShippingThreshold = computed(
    () => page.props.cart?.free_shipping_threshold ?? null,
);

const promises = computed(() => [
    { icon: SparklesIcon, label: 'Skin-first formulas' },
    { icon: RabbitIcon, label: 'Cruelty-free & vegan' },
    { icon: RecycleIcon, label: 'Recyclable packaging' },
    {
        icon: TruckIcon,
        label: freeShippingThreshold.value
            ? `Free delivery over ${formatShort(freeShippingThreshold.value)}`
            : 'Tracked delivery',
    },
]);

const {
    selectedVariant,
    activeImageIndex,
    currentPrice,
    currentComparePrice,
    isInStock,
    availableQuantity,
    unitPriceLabel,
    images,
    selectVariant,
} = useProductVariant(() => props.product);

const cart = useCart();
const quantity = ref(1);
const { isOn: justAdded, trigger: flashJustAdded } = useTimedFlag(2000);
const purchaseControls = ref<HTMLElement | null>(null);

function addToBag() {
    const variant = selectedVariant.value;
    if (!variant || !variant.is_in_stock) return;

    cart.addItem(toCartLine(props.product, variant), quantity.value, true);

    flashJustAdded();
}

// Link previews always use the product's main photo, whichever shade is on screen.
const productUrl = computed(
    () => new URL(page.url, `${page.props.app_url}/`).pathname,
);
const jsonLd = computed(() => [
    productJsonLd(
        props.product,
        `${page.props.app_url}${productUrl.value}`,
        page.props.app_url,
        props.reviews?.data ?? [],
    ),
    breadcrumbJsonLd(props.breadcrumbs, page.props.app_url),
]);
const priceMeta = computed(() =>
    currentPrice.value
        ? [
              {
                  property: 'product:price:amount',
                  content: (currentPrice.value.cents / 100).toFixed(2),
              },
              {
                  property: 'product:price:currency',
                  content: currentPrice.value.currency,
              },
          ]
        : [],
);
</script>

<template>
    <SeoHead
        :title="product.name"
        :description="
            product.short_description || product.description?.slice(0, 160)
        "
        :image="product.main_image"
        type="product"
        :json-ld="jsonLd"
        :meta="priceMeta"
    />

    <Breadcrumbs :items="breadcrumbs" />

    <Container class="py-8 pb-24 lg:py-12 lg:pb-16">
        <div
            class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-16"
        >
            <ProductGallery
                class="min-w-0 lg:col-span-7"
                :images="images"
                v-model:active-index="activeImageIndex"
                :product-name="product.name"
                :discount-percentage="product.discount_percentage"
            />

            <section
                class="flex min-w-0 flex-col gap-8 lg:sticky lg:top-sticky lg:col-span-5"
                aria-labelledby="product-title"
            >
                <!-- Brand, title and price -->
                <div class="flex flex-col gap-4">
                    <div
                        class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold tracking-wider uppercase"
                    >
                        <Link
                            v-if="product.brand"
                            :href="
                                productsIndex.url({
                                    query: { brands: product.brand.slug },
                                })
                            "
                            class="text-clay-600 hover:underline"
                        >
                            {{ product.brand.name }}
                        </Link>
                        <Link
                            v-if="product.category"
                            :href="categoryShow.url(product.category.slug)"
                            class="text-ink-subtle hover:text-ink"
                        >
                            {{ product.category.name }}
                        </Link>
                    </div>

                    <h1
                        id="product-title"
                        class="font-serif text-4xl tracking-tight text-balance text-ink lg:text-5xl"
                    >
                        {{ product.name }}
                    </h1>

                    <p v-if="product.series" class="text-sm text-ink-muted">
                        {{ product.series }} collection
                    </p>

                    <a
                        v-if="product.rating_count > 0 && product.rating_avg"
                        href="#reviews"
                        :aria-label="`Rated ${product.rating_avg.toFixed(1)} out of 5 from ${product.rating_count} ${product.rating_count === 1 ? 'review' : 'reviews'}`"
                        class="flex items-center gap-2 self-start text-sm text-ink-muted hover:text-ink"
                    >
                        <StarRating :value="product.rating_avg" size="md" />
                        <span class="tabular-nums">
                            {{ product.rating_avg.toFixed(1) }}
                        </span>
                        <span class="underline-offset-4 hover:underline">
                            {{ product.rating_count }}
                            {{
                                product.rating_count === 1
                                    ? 'review'
                                    : 'reviews'
                            }}
                        </span>
                    </a>

                    <div class="flex flex-col gap-1">
                        <Price
                            v-if="currentPrice"
                            :amount="currentPrice"
                            :compare-at="currentComparePrice"
                            size="lg"
                        />
                        <p
                            v-if="unitPriceLabel || product.volume"
                            class="text-xs text-ink-subtle"
                        >
                            <span v-if="product.volume">
                                {{ product.volume }} {{ product.unit || 'ml' }}
                            </span>
                            <span
                                v-if="product.volume && unitPriceLabel"
                                aria-hidden="true"
                            >
                                ·
                            </span>
                            <span v-if="unitPriceLabel">
                                {{ unitPriceLabel }}
                            </span>
                            <span v-if="selectedVariant">
                                <span aria-hidden="true">·</span> SKU
                                {{ selectedVariant.sku }}
                            </span>
                        </p>
                    </div>

                    <p
                        v-if="product.short_description"
                        class="text-base text-pretty text-ink-muted"
                    >
                        {{ product.short_description }}
                    </p>
                </div>

                <!-- Offers -->
                <ul
                    v-if="product.promotions && product.promotions.length > 0"
                    class="flex flex-col gap-2 rounded-2xl bg-clay-50 p-4"
                    aria-label="Product promotions"
                >
                    <li
                        v-for="promo in product.promotions"
                        :key="promo.id"
                        class="flex flex-wrap items-center gap-2 text-sm text-ink"
                    >
                        <Badge
                            v-if="promo.code"
                            tone="accent"
                            class="font-mono"
                        >
                            {{ promo.code }}
                        </Badge>
                        <span class="font-medium">{{ promo.name }}</span>
                        <span class="text-ink-muted">
                            {{
                                formatDiscount(
                                    promo.discount_type,
                                    promo.discount_value,
                                )
                            }}
                            off
                        </span>
                    </li>
                </ul>

                <ProductVariantSelector
                    :variants="product.variants"
                    :selected-variant="selectedVariant"
                    :is-in-stock="isInStock"
                    :available-quantity="availableQuantity"
                    @select="selectVariant"
                />

                <div ref="purchaseControls">
                    <ProductPurchasePanel
                        v-model:quantity="quantity"
                        :product="product"
                        :is-in-stock="isInStock"
                        :available-quantity="availableQuantity"
                        :just-added="justAdded"
                        @add="addToBag"
                    />
                </div>

                <ProductBenefitsBadges
                    :skin-types="product.skin_types"
                    :effects="product.effects"
                    :ingredients="product.ingredients"
                    :claims="product.claims"
                />

                <ul
                    class="grid grid-cols-2 gap-4 border-t border-border pt-8"
                    aria-label="Product guarantees"
                >
                    <li
                        v-for="promise in promises"
                        :key="promise.label"
                        class="flex items-center gap-3 text-sm text-ink-muted"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-800"
                        >
                            <component
                                :is="promise.icon"
                                class="size-4"
                                aria-hidden="true"
                            />
                        </span>
                        {{ promise.label }}
                    </li>
                </ul>
            </section>
        </div>

        <ProductDisclosureTabs
            :product="product"
            :selected-variant="selectedVariant"
        />

        <ProductReviews
            class="mt-12 lg:mt-16"
            :product-slug="product.slug"
            :product-name="product.name"
            :reviews="reviews"
            :summary="reviewSummary"
            :state="reviewState"
        />
    </Container>

    <Section
        v-if="!relatedProducts || relatedProducts.length > 0"
        tone="sunken"
        aria-labelledby="related-products-heading"
    >
        <div class="flex flex-col gap-8 lg:gap-12">
            <PageHeader
                level="section"
                heading-id="related-products-heading"
                eyebrow="Pairs well with"
                title="Complete your ritual"
            />
            <WhenVisible data="relatedProducts">
                <template #fallback>
                    <ProductGridSkeleton :count="4" />
                </template>
                <ProductGrid
                    v-if="relatedProducts && relatedProducts.length > 0"
                    :products="relatedProducts"
                    label="Related products"
                />
            </WhenVisible>
        </div>
    </Section>

    <MobileBuyBar
        :product-name="product.name"
        :price="currentPrice"
        :is-in-stock="isInStock"
        :just-added="justAdded"
        :watch-target="purchaseControls"
        @add="addToBag"
    />
</template>
