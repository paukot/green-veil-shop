import { describe, expect, it } from 'vite-plus/test';
import { formatDiscount } from '@/lib/formatters';
import {
    formatCents,
    formatMajorUnits,
    formatTaxRate,
    includedTaxCents,
    money,
} from '@/lib/money';

describe('money', () => {
    it('writes integer cents as the shop currency', () => {
        expect(formatCents(1250)).toBe('€12.50');
        expect(formatCents(0)).toBe('€0.00');
        expect(formatCents(123456)).toBe('€1,234.56');
        expect(money(999)).toEqual({
            cents: 999,
            currency: 'EUR',
            formatted: '€9.99',
        });
    });

    it('drops the decimals of whole amounts in filters and offers', () => {
        expect(formatMajorUnits('20')).toBe('€20');
        expect(formatMajorUnits(19.99)).toBe('€19.99');
        expect(formatDiscount('fixed', 500)).toBe('€5');
        expect(formatDiscount('fixed', 550)).toBe('€5.50');
        expect(formatDiscount('percentage', 1500)).toBe('15%');
        expect(formatDiscount('percentage', 1250)).toBe('12.5%');
    });

    // Same cases as Money::includedTax() in tests/Unit/Support/MoneyTest.php, so the VAT line
    // at checkout always matches what the order stores.
    it.each([
        ['€12.30 at 23 % holds exactly €2.30', 1230, 2300, 230],
        ['€1.00 at 23 % rounds 18.7 cents up', 100, 2300, 19],
        ['€10.00 at 19 % rounds 159.66 cents up', 1000, 1900, 160],
        ['Finland 25.5 % on €99.99', 9999, 2550, 2032],
        ['an exact half cent rounds away from zero', 3, 10000, 2],
        ['zero-rated export', 5000, 0, 0],
        ['nothing to tax', 0, 2300, 0],
    ])(
        'finds the VAT in a tax-inclusive price: %s',
        (_, gross, rateBps, tax) => {
            expect(includedTaxCents(gross, rateBps)).toBe(tax);
        },
    );

    it('labels VAT rates without trailing zeros', () => {
        expect(formatTaxRate(2300)).toBe('23%');
        expect(formatTaxRate(2550)).toBe('25.5%');
        expect(formatTaxRate(0)).toBe('0%');
    });
});
