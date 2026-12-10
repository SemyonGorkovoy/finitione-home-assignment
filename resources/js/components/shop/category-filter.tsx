import { RotateCw } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { useApiGet } from '@/hooks/use-api-get';
import { cn } from '@/lib/utils';
import api from '@/routes/api';
import type { CategorySummary } from '@/types';

/**
 * A row of category badges that filters the shop. It loads the categories
 * itself (GET /api/categories). Several can be on at once; "All" turns them
 * off. The parent owns the selection, so it can keep it in the URL.
 */
export function CategoryFilter({
    selected,
    onChange,
}: {
    selected: number[];
    onChange: (categoryIds: number[]) => void;
}) {
    const {
        data: categories,
        loading,
        failed,
        retry,
    } = useApiGet<CategorySummary[]>(api.categories.index.url());

    if (failed) {
        // The shop still works unfiltered, so this stays small.
        return (
            <p className="flex items-center gap-2 text-sm text-muted-foreground">
                The categories couldn't be loaded.
                <Button variant="ghost" size="sm" onClick={retry}>
                    <RotateCw aria-hidden />
                    Retry
                </Button>
            </p>
        );
    }

    if (loading && categories === null) {
        return (
            <div className="flex flex-wrap gap-2" aria-busy>
                {Array.from({ length: 5 }, (_, i) => (
                    <Skeleton key={i} className="h-8 w-24 rounded-full" />
                ))}
            </div>
        );
    }

    const toggle = (id: number) =>
        onChange(
            selected.includes(id)
                ? selected.filter((selectedId) => selectedId !== id)
                : [...selected, id],
        );

    return (
        <div
            role="group"
            aria-label="Filter by category"
            className="flex flex-wrap gap-2"
        >
            <FilterBadge
                pressed={selected.length === 0}
                onClick={() => onChange([])}
            >
                All
            </FilterBadge>
            {categories?.map((category) => (
                <FilterBadge
                    key={category.id}
                    pressed={selected.includes(category.id)}
                    onClick={() => toggle(category.id)}
                >
                    {category.name}
                    <span className="tabular-nums opacity-70">
                        {category.products_count}
                    </span>
                </FilterBadge>
            ))}
        </div>
    );
}

function FilterBadge({
    pressed,
    onClick,
    children,
}: {
    pressed: boolean;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <Badge
            asChild
            variant={pressed ? 'default' : 'outline'}
            className={cn(
                'h-8 cursor-pointer gap-1.5 rounded-full px-3 text-sm',
                !pressed && 'hover:bg-accent hover:text-accent-foreground',
            )}
        >
            <button type="button" aria-pressed={pressed} onClick={onClick}>
                {children}
            </button>
        </Badge>
    );
}
