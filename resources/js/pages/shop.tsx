import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { shop } from '@/routes';

export default function Shop() {
    return (
        <>
            <Head title="Shop" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Shop"
                    description="Every product at the lowest price any vendor offers."
                />
            </div>
        </>
    );
}

Shop.layout = {
    breadcrumbs: [{ title: 'Shop', href: shop() }],
};
