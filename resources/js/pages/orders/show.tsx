import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { shop } from '@/routes';

type Props = {
    orderId: number;
};

export default function ShowOrder({ orderId }: Props) {
    return (
        <>
            <Head title={`Order #${orderId}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={`Order #${orderId}`}
                    description="Your order and its vendor sub-orders."
                />
            </div>
        </>
    );
}

ShowOrder.layout = {
    breadcrumbs: [{ title: 'Shop', href: shop() }],
};
