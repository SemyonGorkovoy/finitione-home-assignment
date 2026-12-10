import { Store } from 'lucide-react';
import type { ReactNode } from 'react';
import { TotalsRows } from '@/components/shop/price';
import { PricedLineRow } from '@/components/shop/priced-line';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import type { PricedLine, Totals, VendorSummary } from '@/types';

/**
 * One vendor's part of an order: the vendor's name, their lines, and the
 * vendor total. The review page shows one per sub-order checkout will
 * create, and the order page one per sub-order it created.
 */
export function VendorCard({
    vendor,
    lines,
    totals,
    subtitle,
    status,
}: {
    vendor: VendorSummary;
    /** A product appears at most once per vendor, so its id is the key. */
    lines: PricedLine[];
    totals: Totals;
    /** Shown after the vendor's name, e.g. the sub-order number. */
    subtitle?: ReactNode;
    /** Shown at the right of the header, e.g. the notification status. */
    status?: ReactNode;
}) {
    return (
        <Card className="gap-0 py-0">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div className="flex items-center gap-2">
                    <Store
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                    <h3 className="font-medium">{vendor.name}</h3>
                    {subtitle && (
                        <span className="text-sm text-muted-foreground">
                            {subtitle}
                        </span>
                    )}
                </div>
                {status}
            </div>
            <ul className="divide-y">
                {lines.map((line) => (
                    <PricedLineRow key={line.product.id} line={line} />
                ))}
            </ul>
            <TotalsRows
                totals={totals}
                label="Vendor total"
                className="border-t px-4 py-3"
            />
        </Card>
    );
}

/** Placeholder for the vendor cards while the quote or order loads. */
export function VendorCardSkeleton() {
    return (
        <Card className="gap-3 p-4" aria-busy>
            <Skeleton className="h-5 w-40" />
            <Skeleton className="h-12 w-full" />
            <Skeleton className="h-12 w-full" />
        </Card>
    );
}
