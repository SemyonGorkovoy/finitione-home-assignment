import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import type { CartItem } from '@/types';

type CartState = {
    items: CartItem[];
    /** False until the cart has been loaded from localStorage (see CartSync). */
    hydrated: boolean;
    /** Adds to the line's quantity, or starts a new line. */
    add: (productId: number, quantity?: number) => void;
    /** Sets the line's quantity. 0 removes the line. */
    setQuantity: (productId: number, quantity: number) => void;
    remove: (productId: number) => void;
    clear: () => void;
};

/**
 * The cart, kept in the browser's localStorage until checkout. It holds only
 * product ids and quantities: prices and vendors come from the server's quote.
 *
 * The store keeps quantities whole and at least 1. The upper limit belongs to
 * the backend: the UI stops at useMaxQuantity(), and the API rejects more.
 */
export const useCart = create<CartState>()(
    persist(
        (set) => ({
            items: [],
            hydrated: false,

            add: (productId, quantity = 1) =>
                set(({ items }) => {
                    const line = items.find((i) => i.product_id === productId);

                    return {
                        items: line
                            ? withQuantity(
                                  items,
                                  productId,
                                  line.quantity + quantity,
                              )
                            : withQuantity(
                                  [
                                      ...items,
                                      { product_id: productId, quantity: 0 },
                                  ],
                                  productId,
                                  quantity,
                              ),
                    };
                }),

            setQuantity: (productId, quantity) =>
                set(({ items }) => ({
                    items: withQuantity(items, productId, quantity),
                })),

            remove: (productId) =>
                set(({ items }) => ({
                    items: items.filter((i) => i.product_id !== productId),
                })),

            clear: () => set({ items: [] }),
        }),
        {
            name: 'cart',
            // CartSync loads the stored cart after mount; see there.
            skipHydration: true,
            version: 1,
            partialize: ({ items }) => ({ items }),
            // localStorage can hold anything (an old format, a hand edit), so
            // keep only well-formed lines.
            merge: (persisted, current) => ({
                ...current,
                items: sanitize(persisted),
            }),
        },
    ),
);

/** Total quantity across all lines, for the cart badge. */
export const useCartCount = (): number =>
    useCart((state) =>
        state.items.reduce((count, item) => count + item.quantity, 0),
    );

/** The largest quantity per cart line, shared by the backend (CartRequest). */
export const useMaxQuantity = (): number => usePage().props.cart.maxQuantity;

/** Sets one line's quantity, as a whole number; 0 or less drops the line. */
function withQuantity(
    items: CartItem[],
    productId: number,
    quantity: number,
): CartItem[] {
    const whole = Math.max(Math.trunc(quantity), 0);

    return whole === 0
        ? items.filter((i) => i.product_id !== productId)
        : items.map((i) =>
              i.product_id === productId ? { ...i, quantity: whole } : i,
          );
}

function sanitize(persisted: unknown): CartItem[] {
    if (typeof persisted !== 'object' || persisted === null) {
        return [];
    }

    const { items } = persisted as { items?: unknown };

    return Array.isArray(items) ? items.filter(isCartItem) : [];
}

function isCartItem(item: unknown): item is CartItem {
    if (typeof item !== 'object' || item === null) {
        return false;
    }

    const { product_id: productId, quantity } = item as Record<string, unknown>;

    return (
        typeof productId === 'number' &&
        Number.isInteger(productId) &&
        productId > 0 &&
        typeof quantity === 'number' &&
        Number.isInteger(quantity) &&
        quantity >= 1
    );
}

/**
 * Loads the cart from localStorage once the app has mounted, then keeps it in
 * step with other browser tabs. Mount it once, at the app root.
 *
 * Loading waits for mount because pages are server-rendered: the server has
 * no localStorage, so the first browser render must match the server's empty
 * cart, or React reports a hydration mismatch.
 */
export function CartSync(): null {
    useEffect(() => {
        const { persist } = useCart;

        void persist
            .rehydrate()
            .then(() => useCart.setState({ hydrated: true }));

        // Another tab's change fires a `storage` event here.
        const onStorage = (event: StorageEvent) => {
            if (event.key === persist.getOptions().name) {
                void persist.rehydrate();
            }
        };

        window.addEventListener('storage', onStorage);

        return () => window.removeEventListener('storage', onStorage);
    }, []);

    return null;
}
