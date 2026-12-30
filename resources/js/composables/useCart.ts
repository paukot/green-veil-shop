import { computed, ref } from 'vue';
import {
    applyPromotion as cartApplyPromotion,
    removePromotion as cartRemovePromotion,
    sync as cartSync,
} from '@/actions/App/Http/Controllers/CartController';
import { deleteJson, postJson } from '@/lib/api';
import { createDebouncedSync } from '@/lib/debouncedSync';
import { onStoredChange, readStoredList, writeStored } from '@/lib/storage';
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
const MAX_UNTRACKED_QUANTITY = 99;
const DEBOUNCE_DELAY_MS = 600;

// Module-level reactive singleton. The bag starts empty, in the browser as on the server,
// and are read from local storage only once the app has mounted (see hydrateFromStorage),
// so the server-rendered markup and the browser's first render agree.
const items = ref<CartItemData[]>([]);
let isHydratedFromStorage = false;
const appliedPromotion = ref<AppliedPromotionData | null>(null);
const availablePromotions = ref<AvailablePromotionData[]>([]);
const isUpdatingPromotion = ref(false);
const syncWarnings = ref<string[]>([]);
const isInitialized = ref(false);
const isMiniBagOpen = ref(false);
/** Set once the shopper edits the bag in this browser; from then on the local bag is the truth. */
const hasLocalChanges = ref(false);

function loadFromStorage(): CartItemData[] {
    return readStoredList<CartItemData>(STORAGE_KEY);
}

function saveToStorage(cartItems: CartItemData[]) {
    writeStored(STORAGE_KEY, cartItems);
}

/**
 * Load the bag this browser saved and follow changes made in other tabs. Runs once, in the
 * browser, before the first read of local state: the server has no storage to read.
 */
function hydrateFromStorage(): void {
    if (isHydratedFromStorage || typeof window === 'undefined') {
        return;
    }

    isHydratedFromStorage = true;
    items.value = loadFromStorage();

    onStoredChange(STORAGE_KEY, () => {
        items.value = loadFromStorage();
    });
}

/**
 * Pushes the local bag to the server (debounced) and applies the server's verdict on prices,
 * stock and promotions, unless the shopper changed the bag again while the request was out.
 */
const cartSyncer = createDebouncedSync<CartSyncResponse>({
    delayMs: DEBOUNCE_DELAY_MS,
    send: () =>
        postJson<CartSyncResponse>(cartSync.url(), {
            items: items.value.map((i) => ({
                variant_id: i.variant_id,
                quantity: i.quantity,
            })),
        }),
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

/** Keep the shopper's order of lines, take everything else (price, stock) from the server. */
function reconcileWithServerItems(serverItems: CartItemData[]) {
    const serverMap = new Map(serverItems.map((si) => [si.variant_id, si]));

    const updated = items.value
        .filter((local) => serverMap.has(local.variant_id))
        .map((local) => serverMap.get(local.variant_id)!);

    items.value = updated;
    saveToStorage(updated);
}

function maxQuantityFor(line: { available_quantity: number | null }): number {
    return line.available_quantity ?? MAX_UNTRACKED_QUANTITY;
}

function withQuantity(line: CartLineInput, quantity: number): CartItemData {
    return {
        ...line,
        quantity,
        line_total: money(
            multiplyCents(line.price, quantity),
            line.price.currency,
        ),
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
    function addItem(line: CartLineInput, quantity = 1, openMiniBag = false) {
        const existing = items.value.find(
            (i) => i.variant_id === line.variant_id,
        );
        const maxQuantity = maxQuantityFor(line);

        if (existing) {
            const index = items.value.indexOf(existing);
            items.value[index] = withQuantity(
                line,
                Math.min(existing.quantity + quantity, maxQuantity),
            );
        } else {
            items.value.push(
                withQuantity(line, Math.min(quantity, maxQuantity)),
            );
        }

        commitLocalChange();

        if (openMiniBag) {
            isMiniBagOpen.value = true;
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
        const item = items.value[index];
        if (!item) return;

        items.value[index] = withQuantity(
            item,
            Math.min(newQuantity, maxQuantityFor(item)),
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
     * Initialise from a server payload once the page has mounted: on every page through the
     * storefront layout, and with the full bag on the bag and checkout pages. Loads the
     * browser's saved bag first, so it must not be called during server rendering.
     */
    function initFromServer(
        serverItems: CartItemData[],
        serverAppliedPromotion?: AppliedPromotionData | null,
        serverAvailablePromotions?: AvailablePromotionData[],
    ) {
        hydrateFromStorage();

        if (serverAppliedPromotion !== undefined) {
            appliedPromotion.value = serverAppliedPromotion;
        }
        if (serverAvailablePromotions !== undefined) {
            availablePromotions.value = serverAvailablePromotions;
        }

        if (items.value.length === 0 && serverItems && serverItems.length > 0) {
            items.value = [...serverItems];
            saveToStorage(items.value);
        } else if (items.value.length > 0 && !isInitialized.value) {
            cartSyncer.schedule();
        }

        isInitialized.value = true;
    }

    function openMiniBag() {
        isMiniBagOpen.value = true;
    }

    function closeMiniBag() {
        isMiniBagOpen.value = false;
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
        badgeCount,
        isSyncing,
        syncWarnings,
        isMiniBagOpen,
        openMiniBag,
        closeMiniBag,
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
