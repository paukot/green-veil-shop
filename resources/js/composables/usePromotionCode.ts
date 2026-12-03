import { computed, onScopeDispose, ref } from 'vue';
import { useCart } from '@/composables/useCart';
import type {
    AppliedPromotionData,
    AvailablePromotionData,
} from '@/types/storefront';

const SUCCESS_MESSAGE_MS = 3500;

/**
 * The bag's applied promotion and its offers. The page's server props stand in until the
 * cart store has its own answer.
 */
export function useBagPromotions(server: {
    applied: () => AppliedPromotionData | null | undefined;
    available: () => AvailablePromotionData[] | undefined;
}) {
    const cart = useCart();

    const appliedPromotion = computed<AppliedPromotionData | null>(
        () => cart.appliedPromotion.value ?? server.applied() ?? null,
    );

    const availablePromotions = computed<AvailablePromotionData[]>(() =>
        cart.availablePromotions.value.length > 0
            ? cart.availablePromotions.value
            : (server.available() ?? []),
    );

    return { appliedPromotion, availablePromotions };
}

/**
 * Applying and removing a promotion on the bag: one request at a time, with a success
 * message that fades and an error that stays until the next attempt.
 */
export function usePromotionCode() {
    const cart = useCart();
    const isApplying = ref(false);
    const error = ref<string | null>(null);
    const success = ref<string | null>(null);
    let successTimer: ReturnType<typeof setTimeout> | null = null;

    function showSuccess(message: string): void {
        success.value = message;

        if (successTimer) {
            clearTimeout(successTimer);
        }

        successTimer = setTimeout(() => {
            success.value = null;
        }, SUCCESS_MESSAGE_MS);
    }

    async function apply(
        params: { code: string } | { promotion_id: number },
        fallbackError: string,
    ): Promise<void> {
        if (isApplying.value) {
            return;
        }

        error.value = null;
        success.value = null;
        isApplying.value = true;

        const result = await cart.applyPromotion(params);
        isApplying.value = false;

        if (result.success) {
            showSuccess(result.message || 'Promotion applied!');
        } else {
            error.value = result.error || fallbackError;
        }
    }

    /** A code the shopper typed. */
    function applyCode(code: string): Promise<void> {
        if (!code) {
            return Promise.resolve();
        }

        return apply({ code }, 'Invalid promotion code');
    }

    /** One of the automatic offers listed for the bag. */
    function applyOffer(promotionId: number): Promise<void> {
        return apply(
            { promotion_id: promotionId },
            'Failed to apply promotion',
        );
    }

    async function remove(): Promise<void> {
        if (isApplying.value) {
            return;
        }

        error.value = null;
        success.value = null;
        isApplying.value = true;

        await cart.removePromotion();
        isApplying.value = false;
    }

    onScopeDispose(() => {
        if (successTimer) {
            clearTimeout(successTimer);
        }
    });

    return {
        isApplying,
        error,
        success,
        applyCode,
        applyOffer,
        remove,
    };
}
