<script setup lang="ts">
import { computed, ref } from 'vue';
import { useTimedFlag } from '@/composables/useTimedFlag';
import { usePage, WhenVisible } from '@inertiajs/vue3';
import Breadcrumbs from '@/components/storefront/Breadcrumbs.vue';
import SeoHead from '@/components/storefront/SeoHead';
import MobileBuyBar from '@/components/storefront/product/MobileBuyBar.vue';
import ProductAttributes from '@/components/storefront/product/ProductAttributes.vue';
import ProductAvailability from '@/components/storefront/product/ProductAvailability.vue';
import ProductDisclosureTabs from '@/components/storefront/product/ProductDisclosureTabs.vue';
import ProductGallery from '@/components/storefront/product/ProductGallery.vue';
import ProductKeyFacts from '@/components/storefront/product/ProductKeyFacts.vue';
import ProductPurchasePanel from '@/components/storefront/product/ProductPurchasePanel.vue';
import ProductVariantSelector from '@/components/storefront/product/ProductVariantSelector.vue';
import ProductReviews from '@/components/storefront/reviews/ProductReviews.vue';
import ProductGrid from '@/components/storefront/ProductGrid.vue';
import ProductGridSkeleton from '@/components/storefront/skeletons/ProductGridSkeleton.vue';
import { toCartLine, useCart } from '@/composables/useCart';
import { useProductVariant } from '@/composables/useProductVariant';
import { formatDiscount } from '@/lib/formatters';
import { breadcrumbJsonLd, productJsonLd } from '@/lib/seo';
import type { ProductDetailPageProps, SharedProps } from '@/types/storefront';
import Badge from '@/components/ui/Badge.vue';
import Container from '@/components/ui/Container.vue';
import Price from '@/components/ui/Price.vue';
import Section from '@/components/ui/Section.vue';
import SectionHeading from '@/components/ui/SectionHeading.vue';
import StarRating from '@/components/ui/StarRating.vue';

const props = defineProps<ProductDetailPageProps>();

const page = usePage<SharedProps>();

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

    <Container class="py-4 pb-24 lg:py-6 lg:pb-20">
        <!-- One panel. It clips instead of hiding its overflow, which would stop the photo sticking. -->
        <div
            class="overflow-clip rounded-2xl border border-border bg-surface-raised shadow-satin"
        >
            <div class="grid grid-cols-1 items-start lg:grid-cols-2">
                <ProductGallery
                    class="min-w-0 lg:sticky lg:top-sticky"
                    :images="images"
                    v-model:active-index="activeImageIndex"
                    :product-name="product.name"
                    :discount-percentage="product.discount_percentage"
                />

                <section
                    class="flex min-w-0 flex-col gap-6 p-5 sm:p-8 lg:p-10"
                    aria-labelledby="product-title"
                >
                    <div class="flex flex-col gap-3">
                        <h1
                            id="product-title"
                            class="font-serif text-3xl tracking-tight text-balance text-ink xl:text-4xl"
                        >
                            {{ product.name }}
                        </h1>

                        <a
                            v-if="
                                product.rating_count > 0 && product.rating_avg
                            "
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
                    </div>

                    <div class="flex flex-col gap-2">
                        <div
                            class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2"
                        >
                            <Price
                                v-if="currentPrice"
                                :amount="currentPrice"
                                :compare-at="currentComparePrice"
                                size="lg"
                            />
                            <ProductAvailability
                                :is-in-stock="isInStock"
                                :available-quantity="availableQuantity"
                            />
                        </div>
                        <p
                            v-if="product.volume"
                            class="text-xs text-ink-muted tabular-nums"
                        >
                            {{ product.volume }} {{ product.unit || 'ml' }}
                            <template v-if="unitPriceLabel">
                                · {{ unitPriceLabel }}
                            </template>
                        </p>
                    </div>

                    <p
                        v-if="product.short_description"
                        class="text-base text-pretty text-ink-muted"
                    >
                        {{ product.short_description }}
                    </p>

                    <ProductVariantSelector
                        v-if="product.variants && product.variants.length > 1"
                        :variants="product.variants"
                        :selected-variant="selectedVariant"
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

                    <!-- Offers -->
                    <ul
                        v-if="
                            product.promotions && product.promotions.length > 0
                        "
                        class="flex flex-col gap-2 rounded-lg bg-accent-tint p-4"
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
                                class="tabular-nums"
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

                    <ProductKeyFacts :product="product" />
                </section>
            </div>
            <ProductAttributes :product="product" />
        </div>

        <ProductDisclosureTabs
            :product="product"
            :selected-variant="selectedVariant"
        />

        <ProductReviews
            class="mt-16 lg:mt-24"
            :product-slug="product.slug"
            :product-name="product.name"
            :reviews="reviews"
            :summary="reviewSummary"
            :state="reviewState"
        />
    </Container>

    <Section
        v-if="!relatedProducts || relatedProducts.length > 0"
        spacing="sm"
        class="border-t border-border"
        aria-labelledby="related-products-heading"
    >
        <div class="flex flex-col gap-8">
            <SectionHeading
                heading-id="related-products-heading"
                title="Related products"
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
