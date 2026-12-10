import { Minus, Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/**
 * − quantity + buttons. Going below 1 calls onChange(0), which removes the
 * line; at 1 the − button shows a bin to say so.
 */
export function QuantityStepper({
    value,
    max,
    onChange,
    label,
    className,
}: {
    value: number;
    max: number;
    onChange: (quantity: number) => void;
    /** What is being counted, for screen readers, e.g. the product name. */
    label: string;
    className?: string;
}) {
    const removes = value <= 1;

    return (
        <div
            role="group"
            aria-label={`Quantity of ${label}`}
            className={cn('flex items-center gap-1', className)}
        >
            <Button
                variant="outline"
                size="icon"
                onClick={() => onChange(value - 1)}
                aria-label={removes ? `Remove ${label}` : `One fewer ${label}`}
            >
                {removes ? <Trash2 /> : <Minus />}
            </Button>
            <span
                className="min-w-10 text-center font-medium tabular-nums"
                aria-live="polite"
            >
                {value}
            </span>
            <Button
                variant="outline"
                size="icon"
                onClick={() => onChange(value + 1)}
                disabled={value >= max}
                aria-label={`One more ${label}`}
            >
                <Plus />
            </Button>
        </div>
    );
}
