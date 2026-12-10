import { Head, Link, router, useHttp, usePage } from '@inertiajs/react';
import { LogIn, ShoppingCart, Store } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { LoadError } from '@/components/shop/load-error';
import { TotalsRows } from '@/components/shop/price';
import { PricedLineRow } from '@/components/shop/priced-line';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { useCartQuote } from '@/hooks/use-cart-quote';
import { cn } from '@/lib/utils';
import { cart, checkout, shop } from '@/routes';
import api from '@/routes/api';
import orders from '@/routes/orders';
import { useCart } from '@/stores/cart';
import { openLoginDialog } from '@/stores/login-dialog';
import type { ApiResource, CartItem, CartQuote, Order } from '@/types';

export default function Checkout() {
    const items = useCart((state) => state.items);
    const hydrated = useCart((state) => state.hydrated);
    // Set once the order exists. The cart is empty by then, so this keeps the
    // page from showing "Your cart is empty" while the order page opens.
    const [placed, setPlaced] = useState(false);

    return (
        <>
            <Head title="Review order" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Review order"
                    description="Your order is split into one sub-order per vendor."
                />

                {placed ? (
                    <div className="flex items-center justify-center gap-2 py-16 text-muted-foreground">
                        <Spinner />
                        Order placed. Opening it…
                    </div>
                ) : !hydrated ? (
                    <VendorGroupSkeleton />
                ) : items.length === 0 ? (
                    <EmptyCart />
                ) : (
                    <Review items={items} onPlaced={() => setPlaced(true)} />
                )}
            </div>
        </>
    );
}

function Review({
    items,
    onPlaced,
}: {
    items: CartItem[];
    onPlaced: () => void;
}) {
    const { quote, stale, unavailable, error, retry } = useCartQuote(items);
    // Guests see the review; ordering needs a login (from the dialog).
    const isGuest = usePage().props.auth.user === null;
    const clear = useCart((state) => state.clear);
    const { post, processing, transform } = useHttp<
        { items: CartItem[] },
        ApiResource<Order>
    >({ items: [] });
    const [submitFailed, setSubmitFailed] = useState(false);
    const submitting = useRef(false);

    // A product that can't be bought any more is dealt with in the cart,
    // which flags it on its line.
    const firstUnavailable = Object.values(unavailable)[0];

    useEffect(() => {
        if (firstUnavailable !== undefined) {
            // An id, so StrictMode's second effect run doesn't show it twice.
            toast.error(firstUnavailable, { id: 'cart-needs-change' });
            router.visit(cart(), { replace: true });
        }
    }, [firstUnavailable]);

    const ready = quote !== null && !stale && error === null;

    const placeOrder = () => {
        // The ref also stops a second click that lands before React has
        // re-rendered the button as disabled.
        if (!ready || submitting.current) {
            return;
        }

        submitting.current = true;
        setSubmitFailed(false);
        transform(() => ({ items }));

        post(api.checkout.url(), {
            onSuccess: ({ data: order }) => {
                onPlaced();
                clear();
                router.visit(orders.show(order.id), { replace: true });
            },
            // A 422: the cart changed under us (a product sold out, say).
            // The cart shows what's wrong on the line it concerns.
            onError: (errors) => {
                toast.error(
                    String(
                        Object.values(errors)[0] ??
                            'Your cart needs a change before you can order.',
                    ),
                    { id: 'cart-needs-change' },
                );
                router.visit(cart());
            },
            onHttpException: () => setSubmitFailed(true),
            onNetworkError: () => setSubmitFailed(true),
        })
            .catch(() => {
                // Failures are handled above.
            })
            .finally(() => {
                submitting.current = false;
            });
    };

    if (error) {
        return (
            <LoadError
                title="Your order couldn't be priced."
                description={error.message ?? undefined}
                onRetry={retry}
            />
        );
    }

    if (quote === null || firstUnavailable !== undefined) {
        return <VendorGroupSkeleton />;
    }

    return (
        <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
            <div
                className={cn(
                    'flex flex-1 flex-col gap-4 transition-opacity',
                    stale && 'opacity-50',
                )}
                aria-busy={stale}
            >
                <VendorGroups quote={quote} />
            </div>

            <Card className="gap-4 p-4 lg:sticky lg:top-4 lg:w-72">
                <div aria-live="polite">
                    <TotalsRows
                        totals={quote}
                        size="lg"
                        className={cn(
                            'transition-opacity',
                            stale && 'opacity-50',
                        )}
                    />
                </div>
                <p className="text-sm text-muted-foreground">
                    {quote.vendors.length === 1
                        ? 'One vendor gets this order.'
                        : `${quote.vendors.length} vendors each get their part of this order.`}
                </p>

                {submitFailed && (
                    <p className="text-sm text-destructive" role="alert">
                        The order couldn't be placed. Check your connection and
                        try again.
                    </p>
                )}

                {isGuest ? (
                    <Button onClick={openLoginDialog}>
                        <LogIn aria-hidden />
                        Log in to place order
                    </Button>
                ) : (
                    <Button
                        onClick={placeOrder}
                        disabled={!ready || processing}
                    >
                        {processing && <Spinner />}
                        {processing ? 'Placing order…' : 'Place order'}
                    </Button>
                )}
                <Button variant="ghost" asChild>
                    <Link href={cart()}>Back to cart</Link>
                </Button>
            </Card>
        </div>
    );
}

/** One card per vendor: the sub-orders checkout will create. */
function VendorGroups({ quote }: { quote: CartQuote }) {
    return quote.vendors.map(({ vendor, ...totals }) => (
        <Card key={vendor.id} className="gap-0 py-0">
            <div className="flex items-center gap-2 border-b px-4 py-3">
                <Store className="size-4 text-muted-foreground" aria-hidden />
                <h3 className="font-medium">{vendor.name}</h3>
            </div>
            <ul className="divide-y">
                {quote.lines
                    .filter((line) => line.vendor.id === vendor.id)
                    .map((line) => (
                        <PricedLineRow key={line.product.id} line={line} />
                    ))}
            </ul>
            <TotalsRows
                totals={totals}
                label="Vendor total"
                className="border-t px-4 py-3"
            />
        </Card>
    ));
}

function VendorGroupSkeleton() {
    return (
        <Card className="gap-3 p-4" aria-busy>
            <Skeleton className="h-5 w-40" />
            <Skeleton className="h-12 w-full" />
            <Skeleton className="h-12 w-full" />
        </Card>
    );
}

function EmptyCart() {
    return (
        <div className="flex flex-col items-center gap-3 py-16 text-center text-muted-foreground">
            <ShoppingCart className="size-10" aria-hidden />
            <p>Your cart is empty, so there's nothing to order.</p>
            <Button asChild>
                <Link href={shop()}>Browse the shop</Link>
            </Button>
        </div>
    );
}

Checkout.layout = {
    breadcrumbs: [
        { title: 'Cart', href: cart() },
        { title: 'Review order', href: checkout() },
    ],
};
