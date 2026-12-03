import { onMounted, ref } from 'vue';
import { readStoredList, removeStored, writeStored } from '@/lib/storage';

const STORAGE_KEY = 'green_veil_recent_searches';
const MAX_ENTRIES = 5;

/**
 * The last few terms this browser searched for, newest first. Read from local storage after
 * mount, so the server-rendered markup (which has no storage) matches the first client render.
 */
export function useRecentSearches() {
    const recentSearches = ref<string[]>([]);

    onMounted(() => {
        recentSearches.value = readStoredList<unknown>(STORAGE_KEY)
            .filter((term): term is string => typeof term === 'string')
            .slice(0, MAX_ENTRIES);
    });

    function persist(): void {
        writeStored(STORAGE_KEY, recentSearches.value);
    }

    /** Move a term to the top, dropping a case-insensitive duplicate. */
    function remember(term: string): void {
        const clean = term.trim();

        if (!clean) {
            return;
        }

        recentSearches.value = [
            clean,
            ...recentSearches.value.filter(
                (existing) => existing.toLowerCase() !== clean.toLowerCase(),
            ),
        ].slice(0, MAX_ENTRIES);

        persist();
    }

    function clear(): void {
        recentSearches.value = [];
        removeStored(STORAGE_KEY);
    }

    return { recentSearches, remember, clear };
}
