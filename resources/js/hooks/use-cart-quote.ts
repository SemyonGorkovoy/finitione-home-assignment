import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import api from '@/routes/api';
import type { ApiResource, CartItem, CartQuote } from '@/types';

type CartQuoteState = {
    /**
     * The last quote received, or null before the first one. While `stale`,
     * it prices an earlier version of the cart.
     */
    quote: CartQuote | null;
    /** True while `quote` doesn't match the cart yet. */
    stale: boolean;
    /** Why a product can't be bought, by product id. The quote leaves it out. */
    unavailable: Record<number, string>;
    /** Set when the last request failed; `message` is the server's reason. */
    error: { message: string | null } | null;
    retry: () => void;
};

/**
 * Prices the cart on the server, again after every change. A newer change
 * cancels the request in flight.
 *
 * The server rejects a whole cart that holds an unavailable product, so those
 * are noted in `unavailable` and the rest of the cart is priced without them.
 */
export function useCartQuote(items: CartItem[]): CartQuoteState {
    const { post, cancel, transform } = useHttp<
        { items: CartItem[] },
        ApiResource<CartQuote>
    >({ items: [] });
    const [result, setResult] = useState<{
        key: string;
        quote: CartQuote;
    } | null>(null);
    const [unavailable, setUnavailable] = useState<Record<number, string>>({});
    const [error, setError] = useState<CartQuoteState['error']>(null);
    const [attempt, setAttempt] = useState(0);

    // A string, so the effect runs only when the lines to price change.
    const key = JSON.stringify(
        items.filter((item) => !(item.product_id in unavailable)),
    );

    useEffect(() => {
        const sent = JSON.parse(key) as CartItem[];

        setError(null);

        if (sent.length === 0) {
            return;
        }

        transform(() => ({ items: sent }));

        post(api.cart.quote.url(), {
            onSuccess: ({ data }) => setResult({ key, quote: data }),
            // A 422. Errors on a line's product_id mean it can't be bought.
            onError: (errors) => {
                const rejected: Record<number, string> = {};

                for (const [field, message] of Object.entries(errors)) {
                    const line = /^items\.(\d+)\.product_id$/.exec(field);

                    if (line && message) {
                        rejected[sent[Number(line[1])].product_id] =
                            String(message);
                    }
                }

                if (Object.keys(rejected).length > 0) {
                    setUnavailable((known) => ({ ...known, ...rejected }));
                } else {
                    setError({
                        message: String(Object.values(errors)[0] ?? ''),
                    });
                }
            },
            onHttpException: () => setError({ message: null }),
            onNetworkError: () => setError({ message: null }),
        }).catch(() => {
            // Failures are handled above; a cancelled request is ignored.
        });

        return cancel;
    }, [key, attempt, post, cancel, transform]);

    return {
        quote: result?.quote ?? null,
        stale: result?.key !== key,
        unavailable,
        error,
        retry: () => setAttempt((n) => n + 1),
    };
}
