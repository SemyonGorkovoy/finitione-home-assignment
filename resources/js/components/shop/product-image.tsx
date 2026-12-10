import { ImageOff } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ProductSummary } from '@/types';

const sizes = {
    /** Review and order lines. */
    sm: { box: 'size-12 shrink-0 rounded-md', icon: 'size-5' },
    /** Cart lines. */
    md: { box: 'size-20 shrink-0 rounded-md', icon: 'size-6' },
    /** The top of a product card: full width, 4:3. */
    card: { box: 'aspect-[4/3] w-full', icon: 'size-8' },
};

/**
 * A product's photo, or a grey placeholder when it has none.
 *
 * Next to the product's name (cart and order lines) the image adds nothing
 * for a screen reader, so it is hidden from one. On its own, as on a product
 * card, pass `labelled` to describe it by the product's name.
 */
export function ProductImage({
    product,
    size,
    labelled = false,
}: {
    product: Pick<ProductSummary, 'name' | 'image_url'>;
    size: keyof typeof sizes;
    labelled?: boolean;
}) {
    const { box, icon } = sizes[size];

    if (product.image_url === null) {
        return (
            <div
                className={cn(
                    'flex items-center justify-center bg-muted text-muted-foreground',
                    box,
                )}
                aria-hidden={!labelled}
            >
                <ImageOff className={icon} aria-hidden />
                {labelled && <span className="sr-only">No image</span>}
            </div>
        );
    }

    return (
        <img
            src={product.image_url}
            alt={labelled ? product.name : ''}
            loading="lazy"
            className={cn('bg-muted object-cover', box)}
        />
    );
}
