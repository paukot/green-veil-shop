<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed } from 'vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Section from '@/components/ui/Section.vue';
import CatalogListingLayout from '@/components/storefront/CatalogListingLayout.vue';
import { index as productsIndex } from '@/routes/products';
import type { CatalogIndexProps } from '@/types/storefront';

const props = defineProps<CatalogIndexProps>();

const pageTitle = computed(() => {
    if (props.filters.q) {
        return `Search: "${props.filters.q}"`;
    }
    return 'All Products';
});
</script>

<template>
    <SeoHead
        :title="pageTitle"
        description="Explore our complete range of skincare, makeup, hair, body and fragrance from leading beauty brands."
        :noindex="Boolean(filters.q)"
    />

    <Section
        spacing="sm"
        class="border-b border-border"
        aria-labelledby="catalog-heading"
    >
        <PageHeader
            heading-id="catalog-heading"
            :eyebrow="filters.q ? 'Search results' : 'The collection'"
            :title="filters.q ? `&quot;${filters.q}&quot;` : 'All products'"
            :description="
                filters.q
                    ? 'Products matching your search.'
                    : 'Skincare, makeup, hair, body and fragrance from the brands you love.'
            "
        />
    </Section>

    <!-- Main Catalog Content -->
    <CatalogListingLayout
        :products="products"
        :filters="filters"
        :categories="categories"
        :facets="facets"
        :base-url="productsIndex.url()"
        empty-title="No matching products"
    />
</template>
