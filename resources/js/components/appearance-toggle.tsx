import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';

/**
 * Switches between light and dark mode. Until it is used, the page follows
 * the browser's preference ("system"); Settings › Appearance can return to it.
 *
 * Both icons are rendered and the `dark` class on <html> (set before the page
 * paints) picks the visible one, so the server-rendered markup never depends
 * on a preference only the browser knows.
 */
export function AppearanceToggle({ className }: { className?: string }) {
    const { resolvedAppearance, updateAppearance } = useAppearance();

    return (
        <Button
            variant="ghost"
            size="icon"
            className={className}
            onClick={() =>
                updateAppearance(
                    resolvedAppearance === 'dark' ? 'light' : 'dark',
                )
            }
            aria-label="Switch between light and dark mode"
            title="Switch between light and dark mode"
        >
            <Sun className="dark:hidden" />
            <Moon className="hidden dark:block" />
        </Button>
    );
}
