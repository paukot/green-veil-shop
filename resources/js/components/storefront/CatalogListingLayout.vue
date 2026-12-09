<script setup lang="ts">
import { computed, ref } from 'vue';
import FilterSidebar from '@/components/storefront/FilterSidebar.vue';
import Pagination from '@/components/storefront/Pagination.vue';
import ProductGrid from '@/components/storefront/ProductGrid.vue';
import ProductGridSkeleton from '@/components/storefront/skeletons/ProductGridSkeleton.vue';
import ActiveFilterChips from '@/components/storefront/filters/ActiveFilterChips.vue';
import { CATALOG_RELOAD_PROPS, countActiveFilters } from '@/lib/catalogFacets';
import { Deferred } from '@inertiajs/vue3';
import FilterSidebarSkeleton from '@/components/storefront/skeletons/FilterSidebarSkeleton.vue';
import { usePageLoading } from '@/composables/usePageLoading';
import type {
    CatalogFilters,
    CategoryFilterItem,
    FilterFacets,
    PaginatedData,
    ProductCardData,
} from '@/types/storefront';
import { SearchIcon, SlidersHorizontalIcon } from '@lucide/vue';
import Button from '@/components/ui/Button.vue';
import Container from '@/components/ui/Container.vue';
import Drawer from '@/components/ui/Drawer.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

const props = withDefaults(
    defineProps<{
        products: PaginatedData<ProductCardData>;
        filters: CatalogFilters;
        categories?: CategoryFilterItem[];
        facets?: FilterFacets;
        baseUrl: string;
        /** Name of the results region, e.g. "Search results" or "Products in Skincare". */
        resultsLabel?: string;
        showCategoriesInSidebar?: boolean;
        emptyTitle?: string;
        emptyDescription?: string;
    }>(),
    {
        categories: () => [],
        facets: undefined,
        resultsLabel: 'Search results',
        showCategoriesInSidebar: true,
        emptyTitle: 'No matching products',
        emptyDescription:
            "We couldn't find any products matching your selected criteria. Try adjusting your filters or search keywords.",
    },
);

const { isLoading } = usePageLoading();
const mobileFilterOpen = ref(false);
const activeFilterCount = computed(() => countActiveFilters(props.filters));
</script>

<template>
    <Container class="py-8 lg:py-12">
        <div class="flex items-start gap-12">
            <!-- Desktop filters -->
            <aside
                class="hidden w-64 shrink-0 pr-4 lg:block"
                aria-label="Filters"
            >
                <Deferred data="facets">
                    <template #fallback>
                        <FilterSidebarSkeleton />
                    </template>
                    <FilterSidebar
                        :categories="categories"
                        :filters="filters"
                        :facets="facets"
                        :base-url="baseUrl"
                        :show-categories="showCategoriesInSidebar"
                    />
                </Deferred>
            </aside>

            <div
                id="catalog-results"
                role="region"
                :aria-label="resultsLabel"
                :aria-busy="isLoading"
                class="flex min-w-0 flex-1 scroll-mt-24 flex-col gap-6 lg:scroll-mt-sticky"
            >
                <!-- Toolbar -->
                <div
                    class="flex items-center justify-between gap-4 border-b border-border pb-4"
                >
                    <p
                        class="text-sm text-ink-muted"
                        role="status"
                        aria-label="Result count"
                    >
                        <span class="font-semibold text-ink">{{
                            products.meta.total
                        }}</span>
                        {{ products.meta.total === 1 ? 'product' : 'products' }}
                    </p>
                    <Button
                        variant="outline"
                        size="sm"
                        class="lg:hidden"
                        aria-haspopup="dialog"
                        @click="mobileFilterOpen = true"
                    >
                        <template #icon>
                            <SlidersHorizontalIcon
                                class="size-4"
                                aria-hidden="true"
                            />
                        </template>
                        Filter & sort
                        <template v-if="activeFilterCount > 0" #trailing>
                            <span
                                class="flex size-4 items-center justify-center rounded-full bg-rose-900 text-xs leading-4 text-cream-50"
                                aria-hidden="true"
                            >
                                {{ activeFilterCount }}
                            </span>
                            <span class="sr-only">
                                ({{ activeFilterCount }}
                                {{
                                    activeFilterCount === 1
                                        ? 'filter'
                                        : 'filters'
                                }}
                                applied)
                            </span>
                        </template>
                    </Button>
                </div>

                <ActiveFilterChips
                    :filters="filters"
                    :facets="facets"
                    :categories="categories"
                    :base-url="baseUrl"
                />

                <ProductGridSkeleton
                    v-if="isLoading"
                    :count="products.data.length || 12"
                />
                <div
                    v-else-if="products.data.length > 0"
                    class="flex flex-col gap-12"
                >
                    <h2 class="sr-only">Products</h2>
                    <ProductGrid :products="products.data" />
                    <Pagination
                        :links="products.meta.links"
                        :only="CATALOG_RELOAD_PROPS"
                        scroll-target="catalog-results"
                    />
                </div>
                <EmptyState
                    v-else
                    role="status"
                    :title="emptyTitle"
                    :description="emptyDescription"
                >
                    <template #icon>
                        <SearchIcon aria-hidden="true" />
                    </template>
                    <template #actions>
                        <Button :href="baseUrl"> Reset filters </Button>
                    </template>
                </EmptyState>
            </div>
        </div>
    </Container>

    <Drawer
        :open="mobileFilterOpen"
        title="Filter & sort"
        @close="mobileFilterOpen = false"
    >
        <div class="p-6">
            <Deferred data="facets">
                <template #fallback>
                    <FilterSidebarSkeleton />
                </template>
                <FilterSidebar
                    :categories="categories"
                    :filters="filters"
                    :facets="facets"
                    :base-url="baseUrl"
                    :show-categories="showCategoriesInSidebar"
                    @close="mobileFilterOpen = false"
                />
            </Deferred>
        </div>
    </Drawer>
</template>
