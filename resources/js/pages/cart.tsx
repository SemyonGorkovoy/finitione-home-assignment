import { Head, Link } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import Heading from '@/components/heading';
import {
    CartLine,
    CartLineSkeleton,
    UnavailableCartLine,
} from '@/components/shop/cart-line';
import { LoadError } from '@/components/shop/load-error';
import { TotalsRows } from '@/components/shop/price';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { useCartQuote } from '@/hooks/use-cart-quote';
import { cn } from '@/lib/utils';
import { cart, checkout, shop } from '@/routes';
import { useCart } from '@/stores/cart';
import type { CartItem } from '@/types';

export default function Cart() {
    const items = useCart((state) => state.items);
    const hydrated = useCart((state) => state.hydrated);

    return (
        <>
            <Head title="Cart" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Cart"
                    description="Each product goes to its cheapest vendor."
                />

                {!hydrated ? (
                    <Card className="py-0" aria-busy>
                        <ul>
                            <CartLineSkeleton />
                        </ul>
                    </Card>
                ) : items.length === 0 ? (
                    <EmptyCart />
                ) : (
                    <CartContents items={items} />
                )}
            </div>
        </>
    );
}

function CartContents({ items }: { items: CartItem[] }) {
    const { quote, stale, unavailable, error, retry } = useCartQuote(items);
    const hasUnavailable = items.some((item) => item.product_id in unavailable);
    const hasAvailable = items.some(
        (item) => !(item.product_id in unavailable),
    );

    return (
        <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
            <div className="flex flex-1 flex-col gap-4">
                {error && (
                    <LoadError
                        title="The cart couldn't be priced."
                        description={error.message ?? undefined}
                        onRetry={retry}
                    />
                )}

                <Card className="py-0">
                    <ul className="divide-y" aria-busy={stale && !error}>
                        {items.map((item) => {
                            const id = item.product_id;
                            const line = quote?.lines.find(
                                (l) => l.product.id === id,
                            );

                            if (id in unavailable) {
                                return (
                                    <UnavailableCartLine
                                        key={id}
                                        item={item}
                                        reason={unavailable[id]}
                                    />
                                );
                            }

                            return line ? (
                                <CartLine
                                    key={id}
                                    item={item}
                                    line={line}
                                    stale={stale}
                                />
                            ) : (
                                <CartLineSkeleton key={id} />
                            );
                        })}
                    </ul>
                </Card>
            </div>

            <Card className="gap-4 p-4 lg:w-72">
                {hasAvailable && quote ? (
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
                ) : (
                    <div className="flex items-baseline justify-between">
                        <span className="font-medium">Total</span>
                        {hasAvailable ? (
                            <Skeleton className="h-7 w-24" />
                        ) : (
                            <span className="text-muted-foreground">—</span>
                        )}
                    </div>
                )}

                {hasUnavailable && (
                    <p className="text-sm text-muted-foreground">
                        Remove the unavailable products to continue.
                    </p>
                )}

                {stale || error || hasUnavailable ? (
                    <Button disabled>Review order</Button>
                ) : (
                    <Button asChild>
                        <Link href={checkout()}>Review order</Link>
                    </Button>
                )}

                <Button variant="ghost" asChild>
                    <Link href={shop()}>Continue shopping</Link>
                </Button>
            </Card>
        </div>
    );
}

function EmptyCart() {
    return (
        <div className="flex flex-col items-center gap-3 py-16 text-center text-muted-foreground">
            <ShoppingCart className="size-10" aria-hidden />
            <p>Your cart is empty.</p>
            <Button asChild>
                <Link href={shop()}>Browse the shop</Link>
            </Button>
        </div>
    );
}

Cart.layout = {
    breadcrumbs: [{ title: 'Cart', href: cart() }],
};
