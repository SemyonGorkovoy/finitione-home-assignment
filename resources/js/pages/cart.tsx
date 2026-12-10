import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { cart } from '@/routes';

export default function Cart() {
    return (
        <>
            <Head title="Cart" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Cart"
                    description="Each product goes to its cheapest vendor."
                />
            </div>
        </>
    );
}

Cart.layout = {
    breadcrumbs: [{ title: 'Cart', href: cart() }],
};
