import { HttpCancelledError } from '@inertiajs/core';
import { useHttp } from '@inertiajs/vue3';
import { onBeforeUnmount, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { search as productSearch } from '@/actions/App/Http/Controllers/ProductController';
import type { ProductCardData } from '@/types/storefront';

export type SearchSuggestions = {
    products: ProductCardData[];
    categories: Array<{ id: number; slug: string; name: string }>;
    total_matches: number;
};

const MIN_LENGTH = 2;
const DEBOUNCE_MS = 220;

function emptySuggestions(): SearchSuggestions {
    return { products: [], categories: [], total_matches: 0 };
}

/**
 * Product and category suggestions for what the shopper is typing: debounced, with the
 * previous request cancelled when a new one starts. Only the latest request's answer is
 * shown, so a slow early response can never replace the results for a longer query.
 */
export function useSearchSuggestions(query: Ref<string>) {
    const suggestions = ref<SearchSuggestions>(emptySuggestions());
    const isLoading = ref(false);
    const request = useHttp<{ q: string }, SearchSuggestions>({ q: '' });

    let debounceTimer: ReturnType<typeof setTimeout> | null = null;
    let latestRequest = 0;

    async function fetchSuggestions(term: string): Promise<void> {
        const requestNumber = ++latestRequest;

        request.cancel();
        request.q = term;

        try {
            const response = await request.get(productSearch.url());

            if (requestNumber === latestRequest) {
                suggestions.value = response ?? emptySuggestions();
            }
        } catch (error) {
            if (error instanceof HttpCancelledError) {
                return;
            }

            if (requestNumber === latestRequest) {
                suggestions.value = emptySuggestions();
            }
        } finally {
            if (requestNumber === latestRequest) {
                isLoading.value = false;
            }
        }
    }

    watch(query, (value) => {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }

        const term = value.trim();

        if (term.length < MIN_LENGTH) {
            latestRequest++;
            request.cancel();
            suggestions.value = emptySuggestions();
            isLoading.value = false;
            return;
        }

        isLoading.value = true;
        debounceTimer = setTimeout(
            () => void fetchSuggestions(term),
            DEBOUNCE_MS,
        );
    });

    onBeforeUnmount(() => {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        request.cancel();
    });

    return { suggestions, isLoading, minLength: MIN_LENGTH };
}
