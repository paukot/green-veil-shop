import { computed, readonly, ref } from 'vue';
import { sync as favouriteSync } from '@/actions/App/Http/Controllers/FavouriteController';
import { postJson } from '@/lib/api';
import { createDebouncedSync } from '@/lib/debouncedSync';

export type FavouriteSyncResponse = {
    favourites: number[];
    count: number;
};

const STORAGE_KEY = 'green_veil_favourites_v1';
const DEBOUNCE_DELAY_MS = 500;

// Module-level reactive singleton
const productIds = ref<number[]>(loadFromStorage());
const syncError = ref<string | null>(null);
const isInitialized = ref(false);

function loadFromStorage(): number[] {
    if (typeof window === 'undefined' || !window.localStorage) {
        return [];
    }
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed)
            ? parsed.map((id) => Number(id)).filter((id) => id > 0)
            : [];
    } catch {
        return [];
    }
}

function saveToStorage(ids: number[]) {
    if (typeof window === 'undefined' || !window.localStorage) return;
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(ids));
    } catch {
        // Storage full or unavailable
    }
}

// Multi-tab synchronization
if (typeof window !== 'undefined') {
    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) {
            productIds.value = loadFromStorage();
        }
    });
}

/**
 * Pushes local favourites to the server (debounced) and keeps only the IDs it confirms,
 * unless the shopper toggled another product while the request was out.
 */
const favouritesSyncer = createDebouncedSync<FavouriteSyncResponse>({
    delayMs: DEBOUNCE_DELAY_MS,
    send: () => {
        syncError.value = null;

        return postJson<FavouriteSyncResponse>(favouriteSync.url(), {
            product_ids: productIds.value,
        });
    },
    apply: (data) => {
        productIds.value = data.favourites;
        saveToStorage(data.favourites);
    },
    onError: (err) => {
        syncError.value =
            err instanceof Error ? err.message : 'Favourites sync failed';
    },
});

const isSyncing = favouritesSyncer.isSyncing;

/** Persist a shopper's change locally and queue it for the server. */
function commitLocalChange() {
    saveToStorage(productIds.value);
    favouritesSyncer.markChanged();
}

export function useFavourites() {
    const count = computed(() => productIds.value.length);
    const isEmpty = computed(() => productIds.value.length === 0);

    function isFavourited(productId: number): boolean {
        return productIds.value.includes(productId);
    }

    /**
     * Toggles a favourite optimistically and schedules debounced server sync.
     * Returns true if newly added, false if removed.
     */
    function toggle(productId: number): boolean {
        const idx = productIds.value.indexOf(productId);
        let added = false;

        if (idx > -1) {
            productIds.value.splice(idx, 1);
            added = false;
        } else {
            productIds.value.push(productId);
            added = true;
        }

        commitLocalChange();
        return added;
    }

    function add(productId: number) {
        if (productIds.value.includes(productId)) return;
        productIds.value.push(productId);
        commitLocalChange();
    }

    function remove(productId: number) {
        const idx = productIds.value.indexOf(productId);
        if (idx === -1) return;
        productIds.value.splice(idx, 1);
        commitLocalChange();
    }

    function clear() {
        productIds.value = [];
        commitLocalChange();
    }

    async function flushSync(): Promise<number[] | null> {
        const response = await favouritesSyncer.flush();

        return response?.favourites ?? null;
    }

    /**
     * Hydrate from server props (e.g. on layout or page load)
     */
    function initFromServer(serverIds: number[]) {
        if (!serverIds || serverIds.length === 0) {
            isInitialized.value = true;
            return;
        }

        if (productIds.value.length === 0) {
            const sanitized = serverIds
                .map((id) => Number(id))
                .filter((id) => id > 0);
            productIds.value = sanitized;
            saveToStorage(sanitized);
        } else if (!isInitialized.value) {
            favouritesSyncer.schedule();
        }

        isInitialized.value = true;
    }

    return {
        productIds,
        count,
        isEmpty,
        isInitialized: readonly(isInitialized),
        isSyncing,
        syncError,
        isFavourited,
        toggle,
        add,
        remove,
        clear,
        flushSync,
        initFromServer,
    };
}
