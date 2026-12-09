<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SeoHead from '@/components/storefront/SeoHead';
import { breadcrumbJsonLd } from '@/lib/seo';
import type { SharedProps } from '@/types/storefront';
import { show as categoryShow } from '@/actions/App/Http/Controllers/CategoryController';
import Chip from '@/components/ui/Chip.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import Section from '@/components/ui/Section.vue';
import Breadcrumbs from '@/components/storefront/Breadcrumbs.vue';
import CatalogListingLayout from '@/components/storefront/CatalogListingLayout.vue';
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
            category.description ||
            `Shop our curated ${category.name} collection of skincare and cosmetics.`
        "
        :image="category.image"
        :json-ld="jsonLd"
    />

    <!-- Breadcrumbs Navigation -->
    <Breadcrumbs :items="breadcrumbs" />

    <Section
        spacing="sm"
        class="border-b border-border"
        aria-labelledby="category-heading"
    >
        <div class="flex flex-col gap-8">
            <PageHeader
                heading-id="category-heading"
                :eyebrow="category.parent ? category.parent.name : 'Collection'"
                :title="category.name"
                :description="category.description ?? undefined"
            />
            <nav
                v-if="category.children && category.children.length > 0"
                aria-label="Subcategories"
                class="-mx-4 scrollbar-none flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0"
            >
                <Chip
                    v-for="child in category.children"
                    :key="child.id"
                    :href="categoryShow.url(child.slug)"
                >
                    {{ child.name }}
                </Chip>
            </nav>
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
