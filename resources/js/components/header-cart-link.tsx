import { Link } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { COUNT_BADGE } from '@/lib/count-badge';
import { cn } from '@/lib/utils';
import { cart } from '@/routes';
import { useCartCount } from '@/stores/cart';

/**
 * A cart button for the top bar, shown once the cart has something in it.
 * On phones the sidebar is tucked away, so this keeps the cart one tap away.
 *
 * The count is 0 until the cart loads from localStorage after mount, so the
 * server-rendered page never shows it and nothing flickers.
 */
export function HeaderCartLink() {
    const count = useCartCount();

    if (count === 0) {
        return null;
    }

    const label = `Cart, ${count} ${count === 1 ? 'item' : 'items'}`;

    return (
        <Button variant="ghost" size="icon" className="relative" asChild>
            <Link href={cart()} prefetch aria-label={label} title={label}>
                <ShoppingCart aria-hidden />
                <span
                    aria-hidden
                    className={cn(
                        COUNT_BADGE,
                        'absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center text-xs font-medium tabular-nums',
                    )}
                >
                    {count}
                </span>
            </Link>
        </Button>
    );
}
