import { usePage } from '@inertiajs/react';
import { LogIn } from 'lucide-react';
import { AppearanceToggle } from '@/components/appearance-toggle';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { HeaderCartLink } from '@/components/header-cart-link';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { CONTENT_COLUMN } from '@/lib/layout';
import { cn } from '@/lib/utils';
import { openLoginDialog } from '@/stores/login-dialog';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage().props;

    return (
        // Sticks to the top while the page scrolls. The border spans the full
        // width; the contents line up with the page. The rounded top matches
        // the inset content panel's corners.
        <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center border-b border-sidebar-border/50 bg-background/80 backdrop-blur transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:rounded-t-xl">
            <div className={cn(CONTENT_COLUMN, 'flex items-center gap-2 px-4')}>
                <div className="flex items-center gap-2">
                    <SidebarTrigger className="-ml-1" />
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
                <div className="ml-auto flex items-center gap-2">
                    <HeaderCartLink />
                    <AppearanceToggle />
                    {!auth.user && (
                        <Button size="sm" onClick={openLoginDialog}>
                            <LogIn aria-hidden />
                            Log in
                        </Button>
                    )}
                </div>
            </div>
        </header>
    );
}
