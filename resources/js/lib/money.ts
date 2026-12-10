import type { Money } from '@/types';

/** The shop's display currency. The API sends bare amounts. */
const CURRENCY = 'USD';

const formatter = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: CURRENCY,
});

/**
 * "21.50" becomes "$21.50". For display only: the server does all money
 * arithmetic exactly, so the frontend never adds or multiplies amounts.
 */
export function formatMoney(amount: Money): string {
    return formatter.format(Number(amount));
}
