import { Head, Link, router, useHttp } from '@inertiajs/react';
import { ImageOff, ShoppingCart, Store } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { LoadError } from '@/components/shop/load-error';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { useCartQuote } from '@/hooks/use-cart-quote';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import { cart, checkout, shop } from '@/routes';
import api from '@/routes/api';
import orders from '@/routes/orders';
import { useCart } from '@/stores/cart';
import type {
    ApiResource,
    CartItem,
    CartQuote,
    CartQuoteLine,
    Order,
} from '@/types';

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
                <div className="flex items-baseline justify-between">
                    <span className="font-medium">Total</span>
                    <span
                        className={cn(
                            'text-xl font-semibold tabular-nums transition-opacity',
                            stale && 'opacity-50',
                        )}
                        aria-live="polite"
                    >
                        {formatMoney(quote.total)}
                    </span>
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

                <Button onClick={placeOrder} disabled={!ready || processing}>
                    {processing && <Spinner />}
                    {processing ? 'Placing order…' : 'Place order'}
                </Button>
                <Button variant="ghost" asChild>
                    <Link href={cart()}>Back to cart</Link>
                </Button>
            </Card>
        </div>
    );
}

/** One card per vendor: the sub-orders checkout will create. */
function VendorGroups({ quote }: { quote: CartQuote }) {
    return quote.vendors.map(({ vendor, subtotal }) => (
        <Card key={vendor.id} className="gap-0 py-0">
            <div className="flex items-center gap-2 border-b px-4 py-3">
                <Store className="size-4 text-muted-foreground" aria-hidden />
                <h3 className="font-medium">{vendor.name}</h3>
            </div>
            <ul className="divide-y">
                {quote.lines
                    .filter((line) => line.vendor.id === vendor.id)
                    .map((line) => (
                        <ReviewLine key={line.product.id} line={line} />
                    ))}
            </ul>
            <div className="flex justify-between border-t px-4 py-3 text-sm">
                <span className="text-muted-foreground">Subtotal</span>
                <span className="font-medium tabular-nums">
                    {formatMoney(subtotal)}
                </span>
            </div>
        </Card>
    ));
}

function ReviewLine({ line }: { line: CartQuoteLine }) {
    const { product } = line;

    return (
        <li className="flex items-center gap-4 px-4 py-3">
            {product.image_url === null ? (
                <div className="flex size-12 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                    <ImageOff className="size-5" aria-hidden />
                </div>
            ) : (
                <img
                    src={product.image_url}
                    alt=""
                    className="size-12 shrink-0 rounded-md bg-muted object-cover"
                />
            )}
            <div className="flex-1">
                <p className="leading-snug font-medium">{product.name}</p>
                <p className="text-sm text-muted-foreground tabular-nums">
                    {line.quantity} × {formatMoney(line.unit_price)}
                </p>
            </div>
            <p className="font-semibold tabular-nums">
                {formatMoney(line.line_total)}
            </p>
        </li>
    );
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
