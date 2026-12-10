import { AlertCircleIcon, ImageOff, X } from 'lucide-react';
import { DiscountBadge, LinePrice } from '@/components/shop/price';
import { QuantityStepper } from '@/components/shop/quantity-stepper';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import { useCart, useMaxQuantity } from '@/stores/cart';
import type { CartItem, CartQuoteLine } from '@/types';

/**
 * One line of the cart. The quantity comes from the cart and changes at once;
 * vendor and prices come from the quote, and are dimmed while it catches up.
 */
export function CartLine({
    item,
    line,
    stale,
}: {
    item: CartItem;
    line: CartQuoteLine;
    stale: boolean;
}) {
    const setQuantity = useCart((state) => state.setQuantity);
    const remove = useCart((state) => state.remove);
    const maxQuantity = useMaxQuantity();
    const { product, vendor } = line;
    const dimmed = cn('transition-opacity', stale && 'opacity-50');

    return (
        <li className="flex gap-4 p-4">
            {product.image_url === null ? (
                <div className="flex size-20 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                    <ImageOff className="size-6" aria-hidden />
                </div>
            ) : (
                <img
                    src={product.image_url}
                    alt=""
                    className="size-20 shrink-0 rounded-md bg-muted object-cover"
                />
            )}

            <div className="flex flex-1 flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <div className="min-w-40 flex-1 space-y-1">
                    <h3 className="leading-snug font-medium">{product.name}</h3>
                    <p className={cn('text-sm text-muted-foreground', dimmed)}>
                        from {vendor.name} · {formatMoney(line.unit_price)} each
                    </p>
                    {line.discount && (
                        <div className={dimmed}>
                            <DiscountBadge discount={line.discount} />
                        </div>
                    )}
                </div>

                <QuantityStepper
                    value={item.quantity}
                    max={maxQuantity}
                    onChange={(quantity) =>
                        setQuantity(item.product_id, quantity)
                    }
                    label={product.name}
                />

                <LinePrice
                    line={line}
                    className={cn('min-w-24 text-right', dimmed)}
                />

                <Button
                    variant="ghost"
                    size="icon"
                    onClick={() => remove(item.product_id)}
                    aria-label={`Remove ${product.name} from the cart`}
                >
                    <X />
                </Button>
            </div>
        </li>
    );
}

/** A line whose product can't be bought any more. It can only be removed. */
export function UnavailableCartLine({
    item,
    reason,
}: {
    item: CartItem;
    reason: string;
}) {
    const remove = useCart((state) => state.remove);

    return (
        <li className="flex items-center justify-between gap-4 p-4">
            <p className="flex items-center gap-2 text-sm text-destructive">
                <AlertCircleIcon className="size-4 shrink-0" aria-hidden />
                {reason}
            </p>
            <Button
                variant="outline"
                size="sm"
                onClick={() => remove(item.product_id)}
            >
                Remove
            </Button>
        </li>
    );
}

/** Placeholder for a line that has no price yet. */
export function CartLineSkeleton() {
    return (
        <li className="flex items-center gap-4 p-4" aria-hidden>
            <Skeleton className="size-20 shrink-0" />
            <div className="flex-1 space-y-2">
                <Skeleton className="h-5 w-1/2" />
                <Skeleton className="h-4 w-1/3" />
            </div>
            <Skeleton className="h-9 w-28" />
        </li>
    );
}
