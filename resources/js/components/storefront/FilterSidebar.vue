<script setup lang="ts">
import { reactive, ref, useId, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    CheckboxField,
    RadioInput,
    SelectInput,
    TextInput,
} from '@/components/form';
import FilterSection from '@/components/storefront/filters/FilterSection.vue';
import FilterAccordion from '@/components/storefront/filters/FilterAccordion.vue';
import Button from '@/components/ui/Button.vue';
import { CATALOG_RELOAD_PROPS, FACETS, parseList } from '@/lib/catalogFacets';
import type { MultiFacetParam } from '@/lib/catalogFacets';
import { currencySymbol } from '@/lib/money';
import { usePageLoading } from '@/composables/usePageLoading';
import { index as productsIndex } from '@/routes/products';
import type {
    CatalogFilters,
    CategoryFilterItem,
    FilterFacets,
} from '@/types/storefront';

const { isLoading } = usePageLoading();

const props = withDefaults(
    defineProps<{
        categories?: CategoryFilterItem[];
        filters: CatalogFilters;
        facets?: FilterFacets;
        baseUrl?: string;
        showCategories?: boolean;
    }>(),
    {
        categories: () => [],
        facets: undefined,
        baseUrl: () => productsIndex.url(),
        showCategories: true,
    },
);

// Unique per mounted instance (desktop sidebar and mobile drawer), so ids and radio group
// names never collide.
const idPrefix = useId();

const emit = defineEmits<{
    (e: 'close'): void;
}>();

/** The multi-select facets, keyed by URL parameter, as the shopper is editing them. */
function selectionsFrom(
    filters: CatalogFilters,
): Record<MultiFacetParam, string[]> {
    return Object.fromEntries(
        FACETS.map((facet) => [facet.param, parseList(filters[facet.param])]),
    ) as Record<MultiFacetParam, string[]>;
}

function priceInput(value: CatalogFilters['min_price']): string {
    return value !== null && value !== undefined ? String(value) : '';
}

// Local state: edited freely, sent to the server only on "Apply filters".
const selectedCategory = ref<string>(props.filters.category || '');
// A `type="number"` input makes v-model hand back a number once the shopper types in it.
const minPrice = ref<string | number>(priceInput(props.filters.min_price));
const maxPrice = ref<string | number>(priceInput(props.filters.max_price));
const inStock = ref<boolean>(Boolean(props.filters.in_stock));
const highlyRated = ref<boolean>(Number(props.filters.min_rating) >= 4);
const selectedSort = ref<string>(props.filters.sort || 'featured');
const searchQuery = ref<string>(props.filters.q || '');
const selected = reactive(selectionsFrom(props.filters));

// A section starts open when it already has a selection.
const openSections = ref<Record<string, boolean>>({
    sort: true,
    categories: true,
    price: Boolean(props.filters.min_price || props.filters.max_price),
    stock: true,
    ...Object.fromEntries(
        FACETS.map((facet) => [facet.param, selected[facet.param].length > 0]),
    ),
});

// Keep the local state in step when the filters change from outside (chips, back button).
watch(
    () => props.filters,
    (filters) => {
        selectedCategory.value = filters.category || '';
        minPrice.value = priceInput(filters.min_price);
        maxPrice.value = priceInput(filters.max_price);
        inStock.value = Boolean(filters.in_stock);
        highlyRated.value = Number(filters.min_rating) >= 4;
        selectedSort.value = filters.sort || 'featured';
        searchQuery.value = filters.q || '';
        Object.assign(selected, selectionsFrom(filters));
    },
    { deep: true },
);

function toggleFacetValue(param: MultiFacetParam, value: string) {
    const list = selected[param];
    const index = list.indexOf(value);

    if (index > -1) {
        list.splice(index, 1);
    } else {
        list.push(value);
    }
}

function visit(params: Record<string, string | number | boolean>) {
    router.get(props.baseUrl, params, {
        only: CATALOG_RELOAD_PROPS,
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => emit('close'),
    });
}

/** Build the query string from the local state (with any overrides) and load it. */
function applyFilters(overrides: Partial<CatalogFilters> = {}) {
    const params: Record<string, string | number | boolean> = {};

    const q = overrides.q ?? searchQuery.value.trim();
    if (q) params.q = q;

    const category = overrides.category ?? selectedCategory.value;
    if (category) params.category = category;

    for (const facet of FACETS) {
        const value = overrides[facet.param] ?? selected[facet.param].join(',');
        if (value) params[facet.param] = value;
    }

    const min = overrides.min_price ?? priceInput(minPrice.value);
    if (min !== '') params.min_price = Number(min);

    const max = overrides.max_price ?? priceInput(maxPrice.value);
    if (max !== '') params.max_price = Number(max);

    if (overrides.in_stock ?? inStock.value) params.in_stock = true;

    const minRating =
        overrides.min_rating !== undefined
            ? overrides.min_rating
            : highlyRated.value
              ? 4
              : null;
    if (minRating) params.min_rating = minRating;

    const sort = overrides.sort ?? selectedSort.value;
    if (sort && sort !== 'featured') params.sort = sort;

    visit(params);
}

function clearAllFilters() {
    selectedCategory.value = '';
    minPrice.value = '';
    maxPrice.value = '';
    inStock.value = false;
    highlyRated.value = false;
    selectedSort.value = 'featured';
    searchQuery.value = '';
    Object.assign(selected, selectionsFrom({}));

    visit({});
}
</script>

<template>
    <div
        class="flex flex-col [&_:is(button,input,select)]:scroll-mb-28"
        role="group"
        aria-label="Filter options"
    >
        <FilterAccordion v-model:is-open="openSections.sort" title="Sort by">
            <SelectInput
                v-model="selectedSort"
                size="sm"
                aria-label="Sort products"
            >
                <option value="featured">Featured</option>
                <option value="newest">Newest</option>
                <option value="top_rated">Top rated</option>
                <option value="price_asc">Price: low to high</option>
                <option value="price_desc">Price: high to low</option>
                <option value="name_asc">Name: A to Z</option>
                <option value="name_desc">Name: Z to A</option>
            </SelectInput>
        </FilterAccordion>

        <FilterAccordion
            v-if="showCategories && categories.length > 0"
            v-model:is-open="openSections.categories"
            title="Categories"
            :count="selectedCategory ? 1 : 0"
        >
            <div
                class="flex max-h-64 flex-col overflow-y-auto"
                role="radiogroup"
                aria-label="Categories"
            >
                <div>
                    <label
                        class="flex h-8 cursor-pointer items-center gap-3 text-sm text-ink-muted hover:text-ink"
                    >
                        <RadioInput
                            :name="`${idPrefix}_category_filter`"
                            value=""
                            :checked="!selectedCategory"
                            @change="selectedCategory = ''"
                        />
                        <span
                            class="flex-1"
                            :class="{
                                'font-medium text-ink': !selectedCategory,
                            }"
                        >
                            All categories
                        </span>
                    </label>
                </div>
                <div v-for="cat in categories" :key="cat.id">
                    <label
                        class="flex h-8 cursor-pointer items-center gap-3 text-sm text-ink-muted hover:text-ink"
                    >
                        <RadioInput
                            :name="`${idPrefix}_category_filter`"
                            :value="cat.slug"
                            :checked="selectedCategory === cat.slug"
                            @change="selectedCategory = cat.slug"
                        />
                        <span
                            class="flex-1 truncate"
                            :class="{
                                'font-medium text-ink':
                                    selectedCategory === cat.slug,
                            }"
                        >
                            {{ cat.name }}
                        </span>
                        <span
                            class="text-xs text-ink-muted tabular-nums"
                            aria-hidden="true"
                        >
                            {{ cat.products_count }}
                        </span>
                    </label>
                </div>
            </div>
        </FilterAccordion>

        <FilterSection
            v-for="facet in FACETS"
            :key="facet.param"
            v-model:is-open="openSections[facet.param]"
            :title="facet.title"
            :options="facets?.[facet.facet]"
            :selected="selected[facet.param]"
            :search-placeholder="facet.searchPlaceholder"
            @toggle="toggleFacetValue(facet.param, $event)"
        />

        <FilterAccordion
            v-model:is-open="openSections.price"
            :title="`Price (${currencySymbol()})`"
        >
            <div
                class="flex items-center gap-2"
                role="group"
                aria-label="Price range"
            >
                <TextInput
                    v-model="minPrice"
                    type="number"
                    min="0"
                    step="1"
                    placeholder="Min"
                    size="sm"
                    aria-label="Minimum price"
                    @keydown.enter="applyFilters()"
                />
                <span class="text-ink-muted" aria-hidden="true">–</span>
                <TextInput
                    v-model="maxPrice"
                    type="number"
                    min="0"
                    step="1"
                    placeholder="Max"
                    size="sm"
                    aria-label="Maximum price"
                    @keydown.enter="applyFilters()"
                />
            </div>
        </FilterAccordion>

        <div
            class="border-b border-border py-4"
            role="group"
            aria-label="Availability and rating"
        >
            <CheckboxField
                :id="`${idPrefix}-filter-in-stock`"
                v-model="inStock"
                label="In stock only"
            />
            <CheckboxField
                :id="`${idPrefix}-filter-highly-rated`"
                v-model="highlyRated"
                label="Rated 4 stars & up"
                wrapper-class="mt-3"
            />
        </div>

        <!-- Always in reach while the filters scroll by; controls keep clear of it when focused. -->
        <div
            class="sticky bottom-0 -mx-6 -mb-6 flex gap-2 border-t border-border bg-surface-raised p-6 lg:mx-0 lg:mb-0 lg:border-t-0 lg:bg-surface lg:px-0 lg:py-4"
        >
            <Button
                class="flex-1 px-4"
                :loading="isLoading"
                @click="applyFilters()"
            >
                {{ isLoading ? 'Applying' : 'Apply filters' }}
            </Button>
            <Button variant="ghost" class="px-4" @click="clearAllFilters">
                Reset<span class="sr-only"> filters</span>
            </Button>
        </div>
    </div>
</template>
