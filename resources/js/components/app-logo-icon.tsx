import { ShoppingBag } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * The shop's mark: a shopping bag. Callers size and colour it with
 * `className`. It is an outline icon, so `fill-none` overrides the
 * `fill-current` some callers pass.
 */
export default function AppLogoIcon({ className }: { className?: string }) {
    return <ShoppingBag className={cn(className, 'fill-none')} aria-hidden />;
}
