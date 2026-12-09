<script setup lang="ts">
import Chip from '@/components/ui/Chip.vue';
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { CATALOG_RELOAD_PROPS, FACETS, parseList } from '@/lib/catalogFacets';
import { formatMajorUnits } from '@/lib/money';
import type {
    CatalogFilters,
    CategoryFilterItem,
    FilterFacets,
} from '@/types/storefront';

const props = withDefaults(
    defineProps<{
        filters: CatalogFilters;
        facets?: FilterFacets;
        /** Lets the category chip show the category's name instead of its slug. */
        categories?: CategoryFilterItem[];
        baseUrl: string;
    }>(),
    {
        facets: undefined,
        categories: () => [],
    },
);

export type FilterChip = {
    key: keyof CatalogFilters;
    value: string;
    label: string;
    isMulti: boolean;
};

const activeChips = computed<FilterChip[]>(() => {
    const chips: FilterChip[] = [];
    const f = props.filters;

    if (f.q && f.q.trim()) {
        chips.push({
            key: 'q',
            value: f.q,
            label: `Search: "${f.q}"`,
            isMulti: false,
        });
    }

    if (f.category) {
        chips.push({
            key: 'category',
            value: f.category,
            label: `Category: ${
                props.categories.find((cat) => cat.slug === f.category)?.name ??
                f.category
            }`,
            isMulti: false,
        });
    }

    if (f.in_stock) {
        chips.push({
            key: 'in_stock',
            value: 'true',
            label: 'In stock only',
            isMulti: false,
        });
    }

    if (f.min_rating) {
        chips.push({
            key: 'min_rating',
            value: String(f.min_rating),
            label: `Rated ${f.min_rating} stars & up`,
            isMulti: false,
        });
    }

    if (f.min_price || f.max_price) {
        const min = formatMajorUnits(f.min_price || 0);
        const max = f.max_price ? formatMajorUnits(f.max_price) : 'Any';
        chips.push({
            key: 'min_price',
            value: `${f.min_price}_${f.max_price}`,
            label: `Price: ${min} – ${max}`,
            isMulti: false,
        });
    }

    const addMulti = (
        key: keyof CatalogFilters,
        val: string | undefined,
        prefix: string,
        facetList?: Array<{ slug?: string; name?: string; value?: string }>,
    ) => {
        if (!val) return;
        for (const item of parseList(val)) {
            let display = item;
            if (facetList) {
                const found = facetList.find(
                    (fac) =>
                        fac.slug === item ||
                        fac.value === item ||
                        fac.name?.toLowerCase() === item.toLowerCase(),
                );
                if (found?.name) display = found.name;
            }
            chips.push({
                key,
                value: item,
                label: `${prefix}: ${display}`,
                isMulti: true,
            });
        }
    };

    for (const facet of FACETS) {
        addMulti(
            facet.param,
            f[facet.param],
            facet.chipPrefix,
            props.facets?.[facet.facet],
        );
    }

    return chips;
});

function removeChip(chip: FilterChip) {
    const currentParams: Record<
        string,
        string | number | boolean | null | undefined
    > = { ...props.filters };

    if (chip.isMulti) {
        const currentVal = (currentParams[chip.key] as string) || '';
        const remaining = currentVal.split(',').filter((v) => v !== chip.value);

        if (remaining.length > 0) {
            currentParams[chip.key] = remaining.join(',');
        } else {
            delete currentParams[chip.key];
        }
    } else {
        if (chip.key === 'min_price') {
            delete currentParams.min_price;
            delete currentParams.max_price;
        } else {
            delete currentParams[chip.key];
        }
    }

    router.get(props.baseUrl, currentParams, {
        only: CATALOG_RELOAD_PROPS,
        preserveState: true,
        preserveScroll: true,
    });
}

function clearAllFilters() {
    router.get(
        props.baseUrl,
        {},
        {
            only: CATALOG_RELOAD_PROPS,
            preserveState: false,
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <div
        v-if="activeChips.length > 0"
        class="flex flex-wrap items-center gap-2"
        role="group"
        aria-label="Active filters"
    >
        <Chip
            v-for="chip in activeChips"
            :key="`${chip.key}_${chip.value}`"
            static
            removable
            :remove-label="`Remove filter ${chip.label}`"
            @remove="removeChip(chip)"
        >
            {{ chip.label }}
        </Chip>
        <button
            type="button"
            aria-label="Clear all active filters"
            class="ml-2 text-sm font-medium text-rose-800 underline-offset-4 hover:underline"
            @click="clearAllFilters"
        >
            Clear all
        </button>
    </div>
</template>
