import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { cart, checkout } from '@/routes';

export default function Checkout() {
    return (
        <>
            <Head title="Review order" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Review order"
                    description="Your order is split into one sub-order per vendor."
                />
            </div>
        </>
    );
}

Checkout.layout = {
    breadcrumbs: [
        { title: 'Cart', href: cart() },
        { title: 'Review order', href: checkout() },
    ],
};
