import { router } from '@inertiajs/react';
import { ImageOff, ShoppingCart } from 'lucide-react';
import { toast } from 'sonner';
import { QuantityStepper } from '@/components/shop/quantity-stepper';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { formatMoney } from '@/lib/money';
import { cart } from '@/routes';
import { useCart, useMaxQuantity } from '@/stores/cart';
import type { ProductListing } from '@/types';

/**
 * A product with its cheapest offer. "Add to cart" puts one in the cart;
 * after that, − and + change the quantity in the cart.
 */
export function ProductCard({ product }: { product: ProductListing }) {
    const add = useCart((state) => state.add);
    const setQuantity = useCart((state) => state.setQuantity);
    const inCart = useCart(
        (state) =>
            state.items.find((item) => item.product_id === product.id)
                ?.quantity ?? 0,
    );
    const maxQuantity = useMaxQuantity();
    const { vendor, price } = product.cheapest_offer;

    const addToCart = () => {
        add(product.id);
        toast.success(`${product.name} added to your cart`, {
            action: { label: 'View cart', onClick: () => router.visit(cart()) },
        });
    };

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <ProductImage product={product} />

            <div className="flex flex-1 flex-col gap-3 p-4">
                <div className="space-y-1">
                    <Badge variant="secondary">{product.category.name}</Badge>
                    <h3 className="leading-snug font-medium">{product.name}</h3>
                    {product.description && (
                        <p className="line-clamp-2 text-sm text-muted-foreground">
                            {product.description}
                        </p>
                    )}
                </div>

                <div className="mt-auto space-y-0.5">
                    <p className="text-lg font-semibold tabular-nums">
                        {formatMoney(price)}
                    </p>
                    <p className="text-sm text-muted-foreground">
                        from {vendor.name}
                        {product.other_vendors_count > 0 &&
                            ` · + ${product.other_vendors_count} other ${
                                product.other_vendors_count === 1
                                    ? 'vendor'
                                    : 'vendors'
                            }`}
                    </p>
                </div>

                {inCart > 0 ? (
                    <QuantityStepper
                        value={inCart}
                        max={maxQuantity}
                        onChange={(quantity) =>
                            setQuantity(product.id, quantity)
                        }
                        label={product.name}
                        className="justify-between"
                    />
                ) : (
                    <Button onClick={addToCart}>
                        <ShoppingCart />
                        Add to cart
                    </Button>
                )}
            </div>
        </Card>
    );
}

function ProductImage({ product }: { product: ProductListing }) {
    if (product.image_url === null) {
        return (
            <div className="flex aspect-[4/3] items-center justify-center bg-muted text-muted-foreground">
                <ImageOff className="size-8" aria-hidden />
                <span className="sr-only">No image</span>
            </div>
        );
    }

    return (
        <img
            src={product.image_url}
            alt={product.name}
            loading="lazy"
            className="aspect-[4/3] w-full bg-muted object-cover"
        />
    );
}

/** Placeholder with the card's shape, shown while products load. */
export function ProductCardSkeleton() {
    return (
        <Card className="gap-0 overflow-hidden py-0" aria-hidden>
            <Skeleton className="aspect-[4/3] rounded-none" />
            <div className="flex flex-col gap-3 p-4">
                <Skeleton className="h-5 w-20" />
                <Skeleton className="h-5 w-3/4" />
                <Skeleton className="h-4 w-full" />
                <Skeleton className="h-6 w-16" />
                <Skeleton className="h-9 w-full" />
            </div>
        </Card>
    );
}
