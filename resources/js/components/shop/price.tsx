import { Tag } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import type { LineDiscount, PricedLine, Totals } from '@/types';

const discountedText = 'text-green-700 dark:text-green-400';

/**
 * A line's price. With a discount, the original amount is struck through
 * above the discounted one.
 */
export function LinePrice({
    line,
    className,
}: {
    line: Pick<PricedLine, 'subtotal' | 'discount' | 'line_total'>;
    className?: string;
}) {
    if (line.discount === null) {
        return (
            <p className={cn('font-semibold tabular-nums', className)}>
                {formatMoney(line.line_total)}
            </p>
        );
    }

    return (
        <p
            className={cn(
                'flex flex-col items-end leading-tight tabular-nums',
                className,
            )}
        >
            <s className="text-sm text-muted-foreground">
                <span className="sr-only">Was </span>
                {formatMoney(line.subtotal)}
            </s>
            <span className={cn('font-semibold', discountedText)}>
                <span className="sr-only">Now </span>
                {formatMoney(line.line_total)}
            </span>
        </p>
    );
}

/** The deal a line got, e.g. "10% off Home & Kitchen −$5.48". */
export function DiscountBadge({ discount }: { discount: LineDiscount }) {
    return (
        <Badge
            variant="secondary"
            className="bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300"
        >
            <Tag aria-hidden />
            {discount.name}
            <span className="tabular-nums">
                −{formatMoney(discount.amount)}
            </span>
        </Badge>
    );
}

/**
 * Subtotal, discounts and total. Without a discount only the total shows.
 * `size="lg"` is the order summary; the default fits a card footer.
 */
export function TotalsRows({
    totals,
    label = 'Total',
    size = 'sm',
    className,
}: {
    totals: Totals;
    label?: string;
    size?: 'sm' | 'lg';
    className?: string;
}) {
    return (
        <dl
            className={cn(
                'space-y-1 tabular-nums',
                size === 'sm' && 'text-sm',
                className,
            )}
        >
            {totals.discount_total !== null && (
                <>
                    <div className="flex justify-between text-muted-foreground">
                        <dt>Subtotal</dt>
                        <dd>{formatMoney(totals.subtotal)}</dd>
                    </div>
                    <div className={cn('flex justify-between', discountedText)}>
                        <dt>Discounts</dt>
                        <dd>−{formatMoney(totals.discount_total)}</dd>
                    </div>
                </>
            )}
            <div className="flex items-baseline justify-between">
                <dt className="font-medium">{label}</dt>
                <dd
                    className={
                        size === 'lg' ? 'text-xl font-semibold' : 'font-medium'
                    }
                >
                    {formatMoney(totals.total)}
                </dd>
            </div>
        </dl>
    );
}
