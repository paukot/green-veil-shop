import { ref } from 'vue';
import { useCart } from '@/composables/useCart';
import type { LocalCartItem } from '@/composables/useCart';
import { readStoredList, writeStored } from '@/lib/storage';

const STORAGE_KEY = 'green_veil_saved_items_v2';

// Module-level, like the bag: empty until the bag page mounts and loads it (server-safe).
const savedItems = ref<LocalCartItem[]>([]);
let isHydrated = false;

function hydrate(): void {
    if (isHydrated || typeof window === 'undefined') {
        return;
    }

    isHydrated = true;
    savedItems.value = readStoredList<LocalCartItem>(STORAGE_KEY);
}

function persist(): void {
    writeStored(STORAGE_KEY, savedItems.value);
}

/**
 * Lines moved out of the bag to buy another time. They live only in this browser and keep
 * the price they had when saved; moving one back re-prices it through the bag's sync.
 */
export function useSavedForLater() {
    const cart = useCart();

    function saveForLater(variantId: number): void {
        hydrate();

        const item = cart.items.value.find(
            (line) => line.variant_id === variantId,
        );
        if (!item) return;

        cart.removeItem(variantId);

        if (!savedItems.value.some((line) => line.variant_id === variantId)) {
            savedItems.value = [item, ...savedItems.value];
            persist();
        }
    }

    function moveToCart(variantId: number): void {
        hydrate();

        const item = savedItems.value.find(
            (line) => line.variant_id === variantId,
        );
        if (!item) return;

        removeSavedItem(variantId);
        cart.addItem(item, item.quantity, true);
    }

    function removeSavedItem(variantId: number): void {
        hydrate();

        savedItems.value = savedItems.value.filter(
            (line) => line.variant_id !== variantId,
        );
        persist();
    }

    return {
        savedItems,
        /** Load the list saved in this browser; call once the page has mounted. */
        hydrate,
        saveForLater,
        moveToCart,
        removeSavedItem,
    };
}
