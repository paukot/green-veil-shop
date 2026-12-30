<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SeoHead from '@/components/storefront/SeoHead';
import { breadcrumbJsonLd } from '@/lib/seo';
import type { SharedProps } from '@/types/storefront';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import Section from '@/components/ui/Section.vue';
import Breadcrumbs from '@/components/storefront/Breadcrumbs.vue';
import CatalogListingLayout from '@/components/storefront/CatalogListingLayout.vue';
import DepartmentHeading from '@/components/storefront/DepartmentHeading.vue';
import SubcategoryLinks from '@/components/storefront/SubcategoryLinks.vue';
import type { CategoryPageProps } from '@/types/storefront';

const props = defineProps<CategoryPageProps>();

const page = usePage<SharedProps>();
const jsonLd = computed(() =>
    props.breadcrumbs?.length
        ? [breadcrumbJsonLd(props.breadcrumbs, page.props.app_url)]
        : [],
);
</script>

<template>
    <SeoHead
        :title="category.name"
        :description="
            category.description || `Shop ${category.name} at Green Veil.`
        "
        :image="category.image"
        :json-ld="jsonLd"
    />

    <!-- Breadcrumbs Navigation -->
    <Breadcrumbs :items="breadcrumbs" />

    <Section
        spacing="none"
        class="border-b border-border py-8 lg:py-10"
        aria-labelledby="category-heading"
    >
        <div class="flex flex-col gap-6">
            <DepartmentHeading
                heading-id="category-heading"
                :title="category.name"
                :description="category.description ?? undefined"
                :current-url="categoryShow.url(category.slug)"
                :standalone="Boolean(category.parent)"
            />
            <SubcategoryLinks
                v-if="category.children && category.children.length > 0"
                :key="category.id"
                :categories="category.children"
            />
        </div>
    </Section>

    <!-- Main Catalog Content -->
    <CatalogListingLayout
        :products="products"
        :filters="filters"
        :facets="facets"
        :base-url="categoryShow.url(category.slug)"
        :results-label="`Products in ${category.name}`"
        :show-categories-in-sidebar="false"
    />
</template>
