import type { Money } from '@/types/storefront';

let moneyLocale = 'en-IE';
let moneyCurrency = 'EUR';

const formatters = new Map<string, Intl.NumberFormat>();

/**
 * Set the shop's locale and currency once, from the shared `shop` prop, so amounts the
 * storefront computes itself are written exactly like the server writes them.
 */
export function configureMoney(options: {
    locale?: string;
    currency?: string;
}): void {
    moneyLocale = options.locale ?? moneyLocale;
    moneyCurrency = options.currency ?? moneyCurrency;
}

/** "€12.50" from integer cents. */
export function formatCents(
    cents: number,
    currency: string = moneyCurrency,
): string {
    const key = `${moneyLocale}:${currency}`;
    let formatter = formatters.get(key);

    if (!formatter) {
        formatter = new Intl.NumberFormat(moneyLocale, {
            style: 'currency',
            currency,
        });
        formatters.set(key, formatter);
    }

    return formatter.format(cents / 100);
}

/** "€50" rather than "€50.00": whole amounts drop their decimals in marketing copy. */
export function formatShort(amount: Money): string {
    return amount.formatted.replace(/[.,]00(?=\D*$)/, '');
}

/** A whole major-unit amount from a URL filter, e.g. `20` → "€20". */
export function formatMajorUnits(amount: number | string): string {
    return formatCents(Math.round(Number(amount) * 100)).replace(
        /[.,]00(?=\D*$)/,
        '',
    );
}

/** The shop currency's symbol, e.g. "€". */
export function currencySymbol(): string {
    return formatCents(0).replace(/[\d.,\s\u00a0]/g, '');
}

/** A Money value for an amount computed in the browser (e.g. a bag subtotal). */
export function money(cents: number, currency: string = moneyCurrency): Money {
    return { cents, currency, formatted: formatCents(cents, currency) };
}

export function zeroMoney(currency: string = moneyCurrency): Money {
    return money(0, currency);
}

/** Line total in cents: unit price times quantity, never a float. */
export function multiplyCents(amount: Money, quantity: number): number {
    return amount.cents * quantity;
}

/**
 * VAT contained in a tax-inclusive amount, in cents: cents × rate / (1 + rate), rounded half
 * up. Mirrors Money::includedTax() on the server, so checkout shows what the order stores.
 */
export function includedTaxCents(cents: number, rateBps: number): number {
    if (rateBps <= 0 || cents <= 0) return 0;
    const numerator = cents * rateBps;
    const denominator = 10_000 + rateBps;
    const whole = Math.floor(numerator / denominator);
    return 2 * (numerator % denominator) >= denominator ? whole + 1 : whole;
}

/** A VAT rate in basis points as a percentage label, e.g. 2300 → "23%", 2550 → "25.5%". */
export function formatTaxRate(rateBps: number): string {
    return `${Number((rateBps / 100).toFixed(2))}%`;
}
