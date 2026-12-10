import { Head } from '@inertiajs/react';
import { PackageOpen } from 'lucide-react';
import Heading from '@/components/heading';
import { LoadError } from '@/components/shop/load-error';
import {
    ProductCard,
    ProductCardSkeleton,
} from '@/components/shop/product-card';
import { useApiGet } from '@/hooks/use-api-get';
import { shop } from '@/routes';
import api from '@/routes/api';
import type { ProductListing } from '@/types';

const SKELETON_COUNT = 8;

export default function Shop() {
    const {
        data: products,
        loading,
        failed,
        retry,
    } = useApiGet<ProductListing[]>(api.products.index.url());

    return (
        <>
            <Head title="Shop" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Shop"
                    description="Every product at the lowest price any vendor offers."
                />

                {failed ? (
                    <LoadError
                        title="The products couldn't be loaded."
                        onRetry={retry}
                    />
                ) : loading && products === null ? (
                    <ProductGrid aria-busy>
                        {Array.from({ length: SKELETON_COUNT }, (_, i) => (
                            <ProductCardSkeleton key={i} />
                        ))}
                    </ProductGrid>
                ) : products?.length ? (
                    <ProductGrid>
                        {products.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </ProductGrid>
                ) : (
                    <div className="flex flex-col items-center gap-2 py-16 text-center text-muted-foreground">
                        <PackageOpen className="size-10" aria-hidden />
                        <p>No products are on sale right now.</p>
                    </div>
                )}
            </div>
        </>
    );
}

function ProductGrid({ children, ...props }: React.ComponentProps<'div'>) {
    return (
        <div
            className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4"
            {...props}
        >
            {children}
        </div>
    );
}

Shop.layout = {
    breadcrumbs: [{ title: 'Shop', href: shop() }],
};
