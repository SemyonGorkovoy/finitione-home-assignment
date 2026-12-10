import { AlertCircleIcon, RotateCw } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

/** Shown when a page's data failed to load, with a way to try again. */
export function LoadError({
    title,
    onRetry,
}: {
    title: string;
    onRetry: () => void;
}) {
    return (
        <Alert variant="destructive">
            <AlertCircleIcon />
            <AlertTitle>{title}</AlertTitle>
            <AlertDescription>
                <p>Check your connection and try again.</p>
                <Button
                    variant="outline"
                    size="sm"
                    className="mt-2"
                    onClick={onRetry}
                >
                    <RotateCw />
                    Retry
                </Button>
            </AlertDescription>
        </Alert>
    );
}
