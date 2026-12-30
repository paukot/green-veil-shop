<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed } from 'vue';
import Section from '@/components/ui/Section.vue';
import CatalogListingLayout from '@/components/storefront/CatalogListingLayout.vue';
import DepartmentHeading from '@/components/storefront/DepartmentHeading.vue';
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
        spacing="none"
        class="border-b border-border py-8 lg:py-12"
        aria-labelledby="catalog-heading"
    >
        <DepartmentHeading
            heading-id="catalog-heading"
            :title="filters.q ? `&quot;${filters.q}&quot;` : 'All products'"
            :description="
                filters.q
                    ? 'Products matching your search.'
                    : 'Skincare, makeup, hair, body and fragrance.'
            "
            :current-url="productsIndex.url()"
            :standalone="Boolean(filters.q)"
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
