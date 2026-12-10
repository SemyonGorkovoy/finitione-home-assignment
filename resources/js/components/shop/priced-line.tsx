import { ImageOff } from 'lucide-react';
import { DiscountBadge, LinePrice } from '@/components/shop/price';
import { formatMoney } from '@/lib/money';
import type { PricedLine } from '@/types';

/**
 * A read-only line: image, name, quantity × unit price, its discount and
 * price. Used on the review page and the order page.
 */
export function PricedLineRow({ line }: { line: PricedLine }) {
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
            <div className="flex-1 space-y-1">
                <p className="leading-snug font-medium">{product.name}</p>
                <p className="text-sm text-muted-foreground tabular-nums">
                    {line.quantity} × {formatMoney(line.unit_price)}
                </p>
                {line.discount && <DiscountBadge discount={line.discount} />}
            </div>
            <LinePrice line={line} className="text-right" />
        </li>
    );
}
