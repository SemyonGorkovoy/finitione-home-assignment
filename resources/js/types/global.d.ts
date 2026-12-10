import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            cart: {
                /** Largest quantity per cart line; the API rejects more (CartRequest). */
                maxQuantity: number;
            };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
