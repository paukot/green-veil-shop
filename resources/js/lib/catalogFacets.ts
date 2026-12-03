import type { CatalogFilters, FilterFacets } from '@/types/storefront';

/** URL parameters that hold a comma-separated list of facet values. */
export type MultiFacetParam =
    | 'brands'
    | 'skin_types'
    | 'effects'
    | 'ingredients'
    | 'hair_types'
    | 'claims'
    | 'formula_types'
    | 'spf'
    | 'classifications'
    | 'genders'
    | 'manufactured_in';

export type FacetDefinition = {
    /** The query string key, e.g. `?brands=a,b`. */
    param: MultiFacetParam;
    /** Where the options and counts live in the `facets` prop. */
    facet: keyof FilterFacets;
    /** Sidebar heading. */
    title: string;
    /** Short prefix for the active-filter chip, e.g. "Brand: Rituals". */
    chipPrefix: string;
    searchPlaceholder?: string;
};

/**
 * Every multi-select catalogue filter, in sidebar order. The sidebar, the active-filter chips
 * and the active-filter count all read this list, so a new facet is added here once.
 */
export const FACETS: readonly FacetDefinition[] = [
    {
        param: 'brands',
        facet: 'brands',
        title: 'Brands',
        chipPrefix: 'Brand',
        searchPlaceholder: 'Search brand...',
    },
    {
        param: 'skin_types',
        facet: 'skin_types',
        title: 'Skin Types',
        chipPrefix: 'Skin',
        searchPlaceholder: 'Search skin type...',
    },
    {
        param: 'effects',
        facet: 'effects',
        title: 'Effects & Actions',
        chipPrefix: 'Effect',
        searchPlaceholder: 'Search effect...',
    },
    {
        param: 'ingredients',
        facet: 'ingredients',
        title: 'Key Ingredients',
        chipPrefix: 'Active',
        searchPlaceholder: 'Search ingredient...',
    },
    {
        param: 'hair_types',
        facet: 'hair_types',
        title: 'Hair Types',
        chipPrefix: 'Hair',
        searchPlaceholder: 'Search hair type...',
    },
    {
        param: 'claims',
        facet: 'claims',
        title: 'Clean Beauty Claims',
        chipPrefix: 'Claim',
        searchPlaceholder: 'Search claims...',
    },
    {
        param: 'formula_types',
        facet: 'formula_types',
        title: 'Formula & Texture',
        chipPrefix: 'Texture',
        searchPlaceholder: 'Search texture...',
    },
    { param: 'spf', facet: 'spf', title: 'SPF Protection', chipPrefix: 'SPF' },
    {
        param: 'classifications',
        facet: 'classifications',
        title: 'Cosmetic Classification',
        chipPrefix: 'Classification',
    },
    {
        param: 'genders',
        facet: 'genders',
        title: 'Made For',
        chipPrefix: 'Target',
    },
    {
        param: 'manufactured_in',
        facet: 'origins',
        title: 'Country of Origin',
        chipPrefix: 'Origin',
        searchPlaceholder: 'Search origin...',
    },
];

/**
 * The props a filter, sort or page change reloads. The sidebar's facets and categories don't
 * depend on the active filters, so they are fetched once per page and kept.
 */
export const CATALOG_RELOAD_PROPS = ['products', 'filters'];

/** "a, b,,c" → ["a", "b", "c"]. */
export function parseList(value?: string | null): string[] {
    if (!value) {
        return [];
    }

    return value
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean);
}

/** How many filters are applied: one per facet value, plus each single-value filter. */
export function countActiveFilters(filters: CatalogFilters): number {
    let count = 0;

    if (filters.category) count++;
    if (filters.min_price || filters.max_price) count++;
    if (filters.in_stock) count++;
    if (filters.min_rating) count++;
    if (filters.sort && filters.sort !== 'featured') count++;
    if (filters.q) count++;

    for (const facet of FACETS) {
        count += parseList(filters[facet.param]).length;
    }

    return count;
}
