import { Minus, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * − quantity + buttons around a field for typing an exact quantity. Going
 * below 1 calls onChange(0), which removes the line; at 1 the − button shows
 * a bin to say so. Pass `removable={false}` where the line has its own remove
 * button: − then stops at 1.
 *
 * A typed quantity applies on Enter or on leaving the field, so that typing
 * "15" never passes through 1. More than `max` becomes `max`, 0 removes the
 * line, and Escape or an empty field keeps the old quantity.
 */
export function QuantityStepper({
    value,
    max,
    onChange,
    label,
    removable = true,
    className,
}: {
    value: number;
    max: number;
    onChange: (quantity: number) => void;
    /** What is being counted, for screen readers, e.g. the product name. */
    label: string;
    /** Whether − at 1 removes the line. */
    removable?: boolean;
    className?: string;
}) {
    // What is being typed, or null when the field just shows the quantity.
    const [draft, setDraft] = useState<string | null>(null);
    const atOne = value <= 1;
    const removes = atOne && removable;

    const applyDraft = () => {
        setDraft(null);

        if (draft !== null && draft !== '') {
            onChange(Math.min(Number(draft), max));
        }
    };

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
                disabled={atOne && !removable}
                aria-label={removes ? `Remove ${label}` : `One fewer ${label}`}
            >
                {removes ? <Trash2 /> : <Minus />}
            </Button>
            <Input
                inputMode="numeric"
                value={draft ?? value}
                onChange={(event) =>
                    setDraft(event.target.value.replace(/\D/g, ''))
                }
                onFocus={(event) => event.target.select()}
                onBlur={applyDraft}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        applyDraft();
                    } else if (event.key === 'Escape') {
                        setDraft(null);
                    }
                }}
                aria-label={`Quantity of ${label}`}
                className="w-14 rounded-none border-0 border-b px-1 text-center font-medium tabular-nums shadow-none focus-visible:ring-0"
            />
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
