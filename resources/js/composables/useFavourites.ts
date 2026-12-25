import { readonly, ref } from 'vue';
import { sync as favouriteSync } from '@/actions/App/Http/Controllers/FavouriteController';
import { postJson } from '@/lib/api';
import { createDebouncedSync } from '@/lib/debouncedSync';
import { onStoredChange, readStoredList, writeStored } from '@/lib/storage';

export type FavouriteSyncResponse = {
    favourites: number[];
    count: number;
};

const STORAGE_KEY = 'green_veil_favourites_v1';
const DEBOUNCE_DELAY_MS = 500;

// Module-level reactive singleton. Starts empty in the browser as on the server and is read
// from local storage once the app has mounted (see hydrateFromStorage), so the
// server-rendered markup and the browser's first render agree.
const productIds = ref<number[]>([]);
let isHydratedFromStorage = false;
const isInitialized = ref(false);

function loadFromStorage(): number[] {
    return readStoredList<unknown>(STORAGE_KEY)
        .map((id) => Number(id))
        .filter((id) => Number.isInteger(id) && id > 0);
}

function saveToStorage(ids: number[]) {
    writeStored(STORAGE_KEY, ids);
}

/** Load this browser's saved favourites and follow changes made in other tabs, once. */
function hydrateFromStorage(): void {
    if (isHydratedFromStorage || typeof window === 'undefined') {
        return;
    }

    isHydratedFromStorage = true;
    productIds.value = loadFromStorage();

    onStoredChange(STORAGE_KEY, () => {
        productIds.value = loadFromStorage();
    });
}

/**
 * Pushes local favourites to the server (debounced) and keeps only the IDs it confirms,
 * unless the shopper toggled another product while the request was out.
 */
const favouritesSyncer = createDebouncedSync<FavouriteSyncResponse>({
    delayMs: DEBOUNCE_DELAY_MS,
    send: () =>
        postJson<FavouriteSyncResponse>(favouriteSync.url(), {
            product_ids: productIds.value,
        }),
    apply: (data) => {
        productIds.value = data.favourites;
        saveToStorage(data.favourites);
    },
});

/** Persist a shopper's change locally and queue it for the server. */
function commitLocalChange() {
    saveToStorage(productIds.value);
    favouritesSyncer.markChanged();
}

export function useFavourites() {
    /** Count for badges: the server's until this browser's favourites have loaded. */
    function badgeCount(serverCount: number | null | undefined): number {
        return isInitialized.value
            ? productIds.value.length
            : (serverCount ?? 0);
    }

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

    /**
     * Initialise from server props once the page has mounted (layout or wishlist page).
     * Loads the browser's saved favourites first, so it must not run during server rendering.
     */
    function initFromServer(serverIds: number[]) {
        hydrateFromStorage();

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

    /**
     * Send any pending change now and resolve once the server has the latest favourites, or
     * with null when the request failed.
     */
    function flushSync(): Promise<FavouriteSyncResponse | null> {
        return favouritesSyncer.flush();
    }

    return {
        productIds: readonly(productIds),
        isInitialized: readonly(isInitialized),
        badgeCount,
        isFavourited,
        toggle,
        initFromServer,
        flushSync,
    };
}
