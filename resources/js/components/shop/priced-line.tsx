import { DiscountBadge, LinePrice } from '@/components/shop/price';
import { ProductImage } from '@/components/shop/product-image';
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
            <ProductImage product={product} size="sm" />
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
