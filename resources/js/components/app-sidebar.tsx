import { Link } from '@inertiajs/react';
import { ShoppingCart, Store } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { SourceCodeLink } from '@/components/source-code-link';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { cart, shop } from '@/routes';
import { useCartCount } from '@/stores/cart';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const cartCount = useCartCount();

    const mainNavItems: NavItem[] = [
        {
            title: 'Shop',
            href: shop(),
            icon: Store,
        },
        {
            title: 'Cart',
            href: cart(),
            icon: ShoppingCart,
            badge: cartCount,
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={shop()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <SourceCodeLink />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
