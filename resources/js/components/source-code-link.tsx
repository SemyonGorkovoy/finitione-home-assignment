import { ArrowUpRight } from 'lucide-react';
import type { ComponentProps } from 'react';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

const SOURCE_URL =
    'https://github.com/SemyonGorkovoy/finitione-home-assignment';
const LABEL = 'This is a working demo - click here for the source code';

/**
 * A big link to the GitHub repository, in the sidebar's footer above the
 * user menu. When the sidebar is collapsed to icons there's no room for the
 * text, so it shrinks to an icon with the text as its tooltip.
 */
export function SourceCodeLink() {
    return (
        // The footer already pads its contents.
        <SidebarGroup className="p-0">
            <a
                href={SOURCE_URL}
                target="_blank"
                rel="noopener noreferrer"
                className="group/source flex w-full flex-col items-center gap-1.5 rounded-lg border border-muted-foreground/30 bg-background px-2 py-3 text-center shadow-xs transition-colors outline-none group-data-[collapsible=icon]:hidden hover:border-muted-foreground/60 hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50"
            >
                <GitHubMark className="size-6 shrink-0 text-foreground" />
                <span className="text-xs text-muted-foreground">
                    This is a working demo
                </span>
                <span className="flex items-center gap-1 text-[13px] font-medium whitespace-nowrap text-foreground">
                    Click here for the source code
                    <ArrowUpRight
                        className="size-3.5 shrink-0 transition-transform group-hover/source:translate-x-0.5 group-hover/source:-translate-y-0.5"
                        aria-hidden
                    />
                </span>
                <span className="sr-only">(opens in a new tab)</span>
            </a>

            <SidebarMenu className="hidden group-data-[collapsible=icon]:flex">
                <SidebarMenuItem>
                    <SidebarMenuButton asChild tooltip={{ children: LABEL }}>
                        <a
                            href={SOURCE_URL}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <GitHubMark />
                            <span>Source code</span>
                        </a>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>
    );
}

/** GitHub's mark (the Octicon "mark-github"), in the current text colour. */
function GitHubMark(props: ComponentProps<'svg'>) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
            focusable="false"
            {...props}
        >
            <path d="M10.226 17.284c-2.965-.36-5.054-2.493-5.054-5.256 0-1.123.404-2.336 1.078-3.144-.292-.741-.247-2.314.09-2.965.898-.112 2.111.36 2.83 1.01.853-.269 1.752-.404 2.853-.404 1.1 0 1.999.135 2.807.382.696-.629 1.932-1.1 2.83-.988.315.606.36 2.179.067 2.942.72.854 1.101 2 1.101 3.167 0 2.763-2.089 4.852-5.098 5.234.763.494 1.28 1.572 1.28 2.807v2.336c0 .674.561 1.056 1.235.786 4.066-1.55 7.255-5.615 7.255-10.646C23.5 6.188 18.334 1 11.978 1 5.62 1 .5 6.188.5 12.545c0 4.986 3.167 9.12 7.435 10.669.606.225 1.19-.18 1.19-.786V20.63a2.9 2.9 0 0 1-1.078.224c-1.483 0-2.359-.808-2.987-2.313-.247-.607-.517-.966-1.034-1.033-.27-.023-.359-.135-.359-.27 0-.27.45-.471.898-.471.652 0 1.213.404 1.797 1.235.45.651.921.943 1.483.943.561 0 .92-.202 1.437-.719.382-.381.674-.718.944-.943" />
        </svg>
    );
}
