import { computed, readonly, ref } from 'vue';
import {
    applyPromotion as cartApplyPromotion,
    removePromotion as cartRemovePromotion,
    sync as cartSync,
} from '@/actions/App/Http/Controllers/CartController';
import { deleteJson, postJson } from '@/lib/api';
import { createDebouncedSync } from '@/lib/debouncedSync';
import { money, multiplyCents } from '@/lib/money';
import type {
    AppliedPromotionData,
    AvailablePromotionData,
    CartItemData,
    CartSummaryData,
    DeliveryOptionItem,
    Money,
    ProductVariantItem,
} from '@/types/storefront';

/** A bag line as kept in local storage: the server's line shape plus when it was added. */
export type LocalCartItem = CartItemData & {
    added_at: number;
};

/** What a page passes to add a variant to the bag. */
export type CartLineInput = Omit<CartItemData, 'quantity' | 'line_total'>;

export type CartSyncResponse = {
    items: CartItemData[];
    summary: CartSummaryData;
    applied_promotion?: AppliedPromotionData | null;
    available_promotions?: AvailablePromotionData[];
    delivery_options: DeliveryOptionItem[];
    warnings: string[];
};

// v2: lines are keyed by variant and carry Money objects; v1 bags (keyed by product) are ignored.
const STORAGE_KEY = 'green_veil_cart_v2';
const SAVED_STORAGE_KEY = 'green_veil_saved_items_v2';
const MAX_UNTRACKED_QUANTITY = 99;
const DEBOUNCE_DELAY_MS = 600;

// Module-level reactive singleton
const items = ref<LocalCartItem[]>(loadFromStorage());
const savedItems = ref<LocalCartItem[]>(loadSavedFromStorage());
const appliedPromotion = ref<AppliedPromotionData | null>(null);
const availablePromotions = ref<AvailablePromotionData[]>([]);
const isUpdatingPromotion = ref(false);
const syncError = ref<string | null>(null);
const syncWarnings = ref<string[]>([]);
const isInitialized = ref(false);
const isDrawerOpen = ref(false);
/** Set once the shopper edits the bag in this browser; from then on the local bag is the truth. */
const hasLocalChanges = ref(false);

function loadFromStorage(): LocalCartItem[] {
    if (typeof window === 'undefined' || !window.localStorage) {
        return [];
    }
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function saveToStorage(cartItems: LocalCartItem[]) {
    if (typeof window === 'undefined' || !window.localStorage) return;
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(cartItems));
    } catch {
        // Storage quota full or disabled
    }
}

function loadSavedFromStorage(): LocalCartItem[] {
    if (typeof window === 'undefined' || !window.localStorage) {
        return [];
    }
    try {
        const raw = window.localStorage.getItem(SAVED_STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function saveSavedToStorage(savedList: LocalCartItem[]) {
    if (typeof window === 'undefined' || !window.localStorage) return;
    try {
        window.localStorage.setItem(
            SAVED_STORAGE_KEY,
            JSON.stringify(savedList),
        );
    } catch {
        // Storage quota full or disabled
    }
}

// Multi-tab synchronization
if (typeof window !== 'undefined') {
    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) {
            items.value = loadFromStorage();
        }
    });
}

/**
 * Pushes the local bag to the server (debounced) and applies the server's verdict on prices,
 * stock and promotions, unless the shopper changed the bag again while the request was out.
 */
const cartSyncer = createDebouncedSync<CartSyncResponse>({
    delayMs: DEBOUNCE_DELAY_MS,
    send: () => {
        syncError.value = null;

        return postJson<CartSyncResponse>(cartSync.url(), {
            items: items.value.map((i) => ({
                variant_id: i.variant_id,
                quantity: i.quantity,
            })),
        });
    },
    apply: (data) => {
        if (data.warnings && data.warnings.length > 0) {
            syncWarnings.value = data.warnings;
        }

        if (data.applied_promotion !== undefined) {
            appliedPromotion.value = data.applied_promotion;
        }
        if (data.available_promotions !== undefined) {
            availablePromotions.value = data.available_promotions;
        }

        reconcileWithServerItems(data.items);
    },
    onError: (err) => {
        syncError.value =
            err instanceof Error ? err.message : 'Cart sync failed';
    },
});

const isSyncing = computed(
    () => cartSyncer.isSyncing.value || isUpdatingPromotion.value,
);

/** Persist a shopper's change locally and queue it for the server. */
function commitLocalChange() {
    hasLocalChanges.value = true;
    saveToStorage(items.value);
    cartSyncer.markChanged();
}

/** Keep the shopper's order and `added_at`, take everything else (price, stock) from the server. */
function reconcileWithServerItems(serverItems: CartItemData[]) {
    const serverMap = new Map(serverItems.map((si) => [si.variant_id, si]));

    const updated = items.value
        .filter((local) => serverMap.has(local.variant_id))
        .map((local) => ({
            ...serverMap.get(local.variant_id)!,
            added_at: local.added_at,
        }));

    items.value = updated;
    saveToStorage(updated);
}

function maxQuantityFor(line: { available_quantity: number | null }): number {
    return line.available_quantity ?? MAX_UNTRACKED_QUANTITY;
}

function withQuantity(
    line: CartLineInput,
    quantity: number,
    addedAt = Date.now(),
): LocalCartItem {
    return {
        ...line,
        quantity,
        line_total: money(
            multiplyCents(line.price, quantity),
            line.price.currency,
        ),
        added_at: addedAt,
    };
}

/**
 * The bag line for a product's variant, as a product page or card knows it.
 */
export function toCartLine(
    product: {
        id: number;
        name: string;
        slug: string;
        main_image?: string | null;
        brand?: { id: number; name: string; slug: string } | null;
        category?: { id: number; name: string; slug: string } | null;
    },
    variant: ProductVariantItem,
): CartLineInput {
    return {
        variant_id: variant.id,
        product_id: product.id,
        name: product.name,
        variant_name: variant.name,
        slug: product.slug,
        sku: variant.sku,
        image: variant.image ?? product.main_image ?? null,
        price: variant.price,
        compare_at_price: variant.compare_at_price ?? null,
        discount_percentage: variant.discount_percentage ?? null,
        track_inventory: variant.track_inventory,
        available_quantity: variant.available_quantity,
        is_in_stock: variant.is_in_stock,
        formatted_unit_price: variant.formatted_unit_price ?? null,
        brand: product.brand ?? null,
        category: product.category ?? null,
    };
}

export function useCart() {
    const count = computed(() =>
        items.value.reduce((sum, item) => sum + item.quantity, 0),
    );

    /** Recomputed from local lines in cents, so the drawer updates before the server answers. */
    const subtotal = computed<Money>(() => {
        const currency = items.value[0]?.price.currency;

        return money(
            items.value.reduce(
                (sum, item) => sum + multiplyCents(item.price, item.quantity),
                0,
            ),
            currency,
        );
    });

    const isEmpty = computed(() => items.value.length === 0);

    /**
     * Item count for badges. Until this browser changes the bag, an empty local bag may just
     * mean the account's items live on another device, so the server's count is shown instead.
     */
    function badgeCount(serverCount: number | null | undefined): number {
        if (count.value > 0 || hasLocalChanges.value) {
            return count.value;
        }

        return serverCount ?? 0;
    }

    function qualifiesForFreeShipping(threshold: Money | null): boolean {
        return threshold !== null && subtotal.value.cents >= threshold.cents;
    }

    function amountUntilFreeShipping(threshold: Money | null): Money {
        if (threshold === null) {
            return money(0);
        }

        return money(
            Math.max(0, threshold.cents - subtotal.value.cents),
            threshold.currency,
        );
    }

    function freeShippingProgress(threshold: Money | null): number {
        if (threshold === null || threshold.cents <= 0) return 100;

        return Math.min(
            100,
            Math.round((subtotal.value.cents / threshold.cents) * 100),
        );
    }

    /**
     * Add a variant to the bag optimistically and schedule a debounced sync.
     */
    function addItem(line: CartLineInput, quantity = 1, openDrawer = false) {
        const existing = items.value.find(
            (i) => i.variant_id === line.variant_id,
        );
        const maxQuantity = maxQuantityFor(line);

        if (existing) {
            const index = items.value.indexOf(existing);
            items.value[index] = withQuantity(
                line,
                Math.min(existing.quantity + quantity, maxQuantity),
                existing.added_at,
            );
        } else {
            items.value.push(
                withQuantity(line, Math.min(quantity, maxQuantity)),
            );
        }

        commitLocalChange();

        if (openDrawer) {
            isDrawerOpen.value = true;
        }
    }

    /**
     * Update quantity optimistically and schedule a debounced sync.
     */
    function updateQuantity(variantId: number, newQuantity: number) {
        if (newQuantity <= 0) {
            removeItem(variantId);
            return;
        }

        const index = items.value.findIndex((i) => i.variant_id === variantId);
        if (index === -1) return;

        const item = items.value[index];
        items.value[index] = withQuantity(
            item,
            Math.min(newQuantity, maxQuantityFor(item)),
            item.added_at,
        );

        commitLocalChange();
    }

    /**
     * Remove a line optimistically and schedule a debounced sync.
     */
    function removeItem(variantId: number) {
        const idx = items.value.findIndex((i) => i.variant_id === variantId);
        if (idx === -1) return;

        items.value.splice(idx, 1);
        commitLocalChange();
    }

    function clearCart() {
        items.value = [];
        appliedPromotion.value = null;
        commitLocalChange();
    }

    /**
     * Immediately flush any pending debounced sync.
     */
    function flushSync(): Promise<CartSyncResponse | null> {
        return cartSyncer.flush();
    }

    const discount = computed<Money>(
        () =>
            appliedPromotion.value?.discount ??
            money(0, subtotal.value.currency),
    );

    const total = computed<Money>(() =>
        money(
            Math.max(0, subtotal.value.cents - discount.value.cents),
            subtotal.value.currency,
        ),
    );

    async function applyPromotion(params: {
        code?: string;
        promotion_id?: number;
    }): Promise<{ success: boolean; message?: string; error?: string }> {
        isUpdatingPromotion.value = true;
        syncError.value = null;
        try {
            const data = await postJson<{
                applied_promotion?: AppliedPromotionData | null;
                available_promotions?: AvailablePromotionData[];
                message?: string;
            }>(cartApplyPromotion.url(), params);

            appliedPromotion.value = data.applied_promotion ?? null;
            if (data.available_promotions) {
                availablePromotions.value = data.available_promotions;
            }
            return { success: true, message: data.message };
        } catch (err: unknown) {
            const message =
                err instanceof Error
                    ? err.message
                    : 'Network error while applying promotion';
            return { success: false, error: message };
        } finally {
            isUpdatingPromotion.value = false;
        }
    }

    async function removePromotion(): Promise<{
        success: boolean;
        message?: string;
    }> {
        isUpdatingPromotion.value = true;
        try {
            const data = await deleteJson<{
                available_promotions?: AvailablePromotionData[];
                message?: string;
            }>(cartRemovePromotion.url());

            appliedPromotion.value = null;
            if (data.available_promotions) {
                availablePromotions.value = data.available_promotions;
            }
            return { success: true, message: data.message };
        } catch {
            return { success: false };
        } finally {
            isUpdatingPromotion.value = false;
        }
    }

    /**
     * Initialize/hydrate from a server payload on page load or cart page visit.
     */
    function initFromServer(
        serverItems: CartItemData[],
        serverAppliedPromotion?: AppliedPromotionData | null,
        serverAvailablePromotions?: AvailablePromotionData[],
    ) {
        if (serverAppliedPromotion !== undefined) {
            appliedPromotion.value = serverAppliedPromotion;
        }
        if (serverAvailablePromotions !== undefined) {
            availablePromotions.value = serverAvailablePromotions;
        }

        if (items.value.length === 0 && serverItems && serverItems.length > 0) {
            const now = Date.now();
            const mapped: LocalCartItem[] = serverItems.map((si) => ({
                ...si,
                added_at: now,
            }));

            items.value = mapped;
            saveToStorage(mapped);
        } else if (items.value.length > 0 && !isInitialized.value) {
            cartSyncer.schedule();
        }

        isInitialized.value = true;
    }

    function openDrawer() {
        isDrawerOpen.value = true;
    }

    function closeDrawer() {
        isDrawerOpen.value = false;
    }

    function saveForLater(variantId: number) {
        const item = items.value.find((i) => i.variant_id === variantId);
        if (!item) return;

        removeItem(variantId);

        if (!savedItems.value.some((i) => i.variant_id === variantId)) {
            savedItems.value = [item, ...savedItems.value];
            saveSavedToStorage(savedItems.value);
        }
    }

    function moveToCart(variantId: number) {
        const item = savedItems.value.find((i) => i.variant_id === variantId);
        if (!item) return;

        savedItems.value = savedItems.value.filter(
            (i) => i.variant_id !== variantId,
        );
        saveSavedToStorage(savedItems.value);

        addItem(item, item.quantity, true);
    }

    function removeSavedItem(variantId: number) {
        savedItems.value = savedItems.value.filter(
            (i) => i.variant_id !== variantId,
        );
        saveSavedToStorage(savedItems.value);
    }

    return {
        items,
        count,
        subtotal,
        discount,
        total,
        appliedPromotion,
        availablePromotions,
        isEmpty,
        isInitialized,
        hasLocalChanges: readonly(hasLocalChanges),
        badgeCount,
        isSyncing,
        syncError,
        syncWarnings,
        isDrawerOpen,
        openDrawer,
        closeDrawer,
        savedItems,
        saveForLater,
        moveToCart,
        removeSavedItem,
        addItem,
        updateQuantity,
        removeItem,
        clearCart,
        flushSync,
        initFromServer,
        applyPromotion,
        removePromotion,
        qualifiesForFreeShipping,
        amountUntilFreeShipping,
        freeShippingProgress,
    };
}
