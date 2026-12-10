import { Link } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { shop } from '@/routes';

/** Shown instead of the cart's contents when it has none, with a way back to the shop. */
export function EmptyCart({
    message = 'Your cart is empty.',
}: {
    message?: string;
}) {
    return (
        <div className="flex flex-col items-center gap-3 py-16 text-center text-muted-foreground">
            <ShoppingCart className="size-10" aria-hidden />
            <p>{message}</p>
            <Button asChild>
                <Link href={shop()}>Browse the shop</Link>
            </Button>
        </div>
    );
}
