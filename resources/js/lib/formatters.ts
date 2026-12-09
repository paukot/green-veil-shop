import type { BadgeTone } from '@/components/ui/Badge.vue';
import { formatCents } from '@/lib/money';

/**
 * Format status strings with underscores into clean capitalized title text.
 * e.g. "pending_payment" -> "Pending Payment"
 */
export function formatStatusLabel(status: string): string {
    if (!status) return '';
    return status
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

/**
 * Badge tone for an order fulfilment status.
 */
export function getOrderStatusTone(status: string): BadgeTone {
    switch (status) {
        case 'paid':
        case 'delivered':
            return 'success';
        case 'processing':
        case 'shipped':
            return 'brand';
        case 'pending_payment':
            return 'warning';
        case 'cancelled':
        case 'refunded':
        default:
            return 'neutral';
    }
}

/**
 * Badge tone for a payment lifecycle status.
 */
export function getPaymentStatusTone(paymentStatus: string): BadgeTone {
    switch (paymentStatus) {
        case 'paid':
            return 'success';
        case 'unpaid':
            return 'warning';
        case 'partially_refunded':
        case 'refunded':
            return 'accent';
        case 'failed':
        case 'expired':
            return 'danger';
        default:
            return 'neutral';
    }
}

/**
 * "10%" or "€5": whole amounts drop their decimals, which read as noise in offers.
 *
 * `discountValue` is in hundredths either way: basis points for a percentage (1500 = 15 %),
 * cents for a fixed amount.
 */
export function formatDiscount(
    discountType: string,
    discountValue: number,
): string {
    if (discountType === 'percentage') {
        const percent = discountValue / 100;

        return `${Number.isInteger(percent) ? percent : percent.toFixed(1)}%`;
    }

    return formatCents(discountValue).replace(/[.,]00(?=\D*$)/, '');
}

/**
 * How a bag line is named in controls ("Remove ... from bag"): the product, plus its shade or
 * size when it has one, so two variants of one product stay distinguishable.
 */
export function cartLineLabel(item: {
    name: string;
    variant_name?: string | null;
}): string {
    return item.variant_name && item.variant_name !== item.name
        ? `${item.name} (${item.variant_name})`
        : item.name;
}
