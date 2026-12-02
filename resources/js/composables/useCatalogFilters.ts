import { computed, ref, type Ref } from 'vue';
import { countActiveFilters } from '@/lib/catalogFacets';
import type { CatalogFilters } from '@/types/storefront';

/**
 * Calculates active filter count across all catalog facets and manages mobile filter drawer state.
 */
export function useCatalogFilters(
    filters: Ref<CatalogFilters> | (() => CatalogFilters),
) {
    const mobileFilterOpen = ref(false);

    const getFilters =
        typeof filters === 'function' ? filters : () => filters.value;

    const activeFilterCount = computed(() => countActiveFilters(getFilters()));

    return {
        mobileFilterOpen,
        activeFilterCount,
    };
}
