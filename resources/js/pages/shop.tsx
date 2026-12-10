import { Head, InfiniteScroll, router, usePage } from '@inertiajs/react';
import { PackageOpen } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { CategoryFilter } from '@/components/shop/category-filter';
import {
    ProductCard,
    ProductCardSkeleton,
} from '@/components/shop/product-card';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { shop } from '@/routes';
import type { Paginated, ProductListing } from '@/types';

/** The grid the product cards, and the placeholders while a page loads, sit in. */
const GRID = 'grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4';

/**
 * The shop. The server renders the page of products named by `?page=N`;
 * <InfiniteScroll> then loads the next page as the end of the list comes
 * into view (and the one before, when opened on a later page), appending it
 * to the list and keeping `?page=N` in the URL in step with the scroll.
 *
 * The category badges filter the list through `?categories[]=N`. Each change
 * is a visit, so it's a browser history entry: Back returns to the previous
 * filter, and the badges follow because they're read from the URL.
 */
export default function Shop({
    products,
}: {
    products: Paginated<ProductListing>;
}) {
    const selected = useSelectedCategories();
    const [filtering, setFiltering] = useState(false);

    const filterBy = (categoryIds: number[]) => {
        const ids = [...categoryIds].sort((a, b) => a - b);

        router.get(
            shop.url(ids.length > 0 ? { query: { categories: ids } } : {}),
            {},
            {
                // Only the products change. `reset` replaces the list
                // instead of appending to it, and starts again at page 1.
                only: ['products'],
                reset: ['products'],
                preserveState: true,
                preserveScroll: true,
                onStart: () => setFiltering(true),
                onFinish: () => setFiltering(false),
            },
        );
    };

    return (
        <>
            <Head title="Shop" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Shop"
                    description="Every product at the lowest price any vendor offers."
                />

                <CategoryFilter selected={selected} onChange={filterBy} />

                {products.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 py-16 text-center text-muted-foreground">
                        <PackageOpen className="size-10" aria-hidden />
                        {selected.length > 0 ? (
                            <>
                                <p>No products in the selected categories.</p>
                                <Button
                                    variant="outline"
                                    onClick={() => filterBy([])}
                                >
                                    Show all products
                                </Button>
                            </>
                        ) : (
                            <p>No products are on sale right now.</p>
                        )}
                    </div>
                ) : (
                    <InfiniteScroll
                        // A new filter starts a new list, from page 1.
                        key={selected.join(',')}
                        data="products"
                        // Start loading a little before the end is reached.
                        buffer={400}
                        aria-busy={filtering}
                        className={cn(
                            GRID,
                            'transition-opacity',
                            filtering && 'opacity-60',
                        )}
                        previous={({ loading }) =>
                            loading && <LoadingCards className="mb-4" />
                        }
                        next={({ loading, hasMore }) =>
                            loading ? (
                                <LoadingCards className="mt-4" />
                            ) : (
                                !hasMore && (
                                    <p className="py-8 text-center text-sm text-muted-foreground">
                                        {products.meta.total === 1
                                            ? "That's the only product."
                                            : `That's all ${products.meta.total} products.`}
                                    </p>
                                )
                            )
                        }
                    >
                        {products.data.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </InfiniteScroll>
                )}
            </div>
        </>
    );
}

/**
 * The category ids in the URL's `categories[]=N`, so the badges follow the
 * browser history. Works on the server too.
 */
function useSelectedCategories(): number[] {
    const { url } = usePage();
    const params = new URL(url, 'http://localhost').searchParams;

    return [...params.entries()]
        .filter(([key]) => /^categories\[\d*\]$/.test(key))
        .map(([, value]) => Number(value))
        .filter((id) => Number.isInteger(id) && id > 0);
}

/** Placeholder cards while the next (or previous) page loads. */
function LoadingCards({ className }: { className?: string }) {
    return (
        <div className={cn(GRID, className)} aria-busy>
            {Array.from({ length: 3 }, (_, i) => (
                <ProductCardSkeleton key={i} />
            ))}
        </div>
    );
}

Shop.layout = {
    breadcrumbs: [{ title: 'Shop', href: shop() }],
};
