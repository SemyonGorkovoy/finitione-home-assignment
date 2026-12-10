import { Head, Link } from '@inertiajs/react';
import { BellRing, CircleCheck, ImageOff, Store } from 'lucide-react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import { LoadError } from '@/components/shop/load-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { useApiGet } from '@/hooks/use-api-get';
import { formatDateTime } from '@/lib/date';
import { formatMoney } from '@/lib/money';
import { shop } from '@/routes';
import api from '@/routes/api';
import type { Order, OrderItem, SubOrder } from '@/types';

type Props = {
    orderId: number;
};

/** How often to look again while a vendor notification is still queued. */
const POLL_MS = 3000;
/** Then give up, e.g. when no queue worker runs. 20 × 3 s = one minute. */
const MAX_POLLS = 20;

export default function ShowOrder({ orderId }: Props) {
    const {
        data: order,
        failed,
        retry,
    } = useApiGet<Order>(api.orders.show.url(orderId));

    const pending =
        order?.sub_orders.some((sub) => sub.notified_at === null) ?? false;
    const polls = useAutoRefresh(pending && !failed, retry);

    return (
        <>
            <Head title={`Order #${orderId}`} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title={`Order #${orderId}`}
                    description={
                        order?.created_at
                            ? `Placed ${formatDateTime(order.created_at)}`
                            : 'Your order and its vendor sub-orders.'
                    }
                />

                {failed && order === null ? (
                    <LoadError
                        title="The order couldn't be loaded."
                        onRetry={retry}
                    />
                ) : order === null ? (
                    <OrderSkeleton />
                ) : (
                    <OrderDetails
                        order={order}
                        waiting={pending && polls < MAX_POLLS && !failed}
                    />
                )}
            </div>
        </>
    );
}

/**
 * Calls `refresh` every POLL_MS while `active`, at most MAX_POLLS times.
 * Returns how many times it has refreshed.
 */
function useAutoRefresh(active: boolean, refresh: () => void): number {
    const [count, setCount] = useState(0);

    useEffect(() => {
        if (!active || count >= MAX_POLLS) {
            return;
        }

        const timer = window.setTimeout(() => {
            setCount((n) => n + 1);
            refresh();
        }, POLL_MS);

        return () => window.clearTimeout(timer);
    }, [active, count, refresh]);

    return count;
}

function OrderDetails({ order, waiting }: { order: Order; waiting: boolean }) {
    return (
        <div className="flex flex-col gap-4 lg:flex-row lg:items-start">
            <div className="flex flex-1 flex-col gap-4">
                {order.sub_orders.map((subOrder) => (
                    <SubOrderCard
                        key={subOrder.id}
                        subOrder={subOrder}
                        waiting={waiting}
                    />
                ))}
            </div>

            <Card className="gap-4 p-4 lg:w-72">
                <div className="flex items-baseline justify-between">
                    <span className="font-medium">Total</span>
                    <span className="text-xl font-semibold tabular-nums">
                        {formatMoney(order.total)}
                    </span>
                </div>
                <p className="text-sm text-muted-foreground">
                    {order.sub_orders.length === 1
                        ? 'Sent to one vendor.'
                        : `Split into ${order.sub_orders.length} sub-orders, one per vendor.`}
                </p>
                <Button variant="outline" asChild>
                    <Link href={shop()}>Continue shopping</Link>
                </Button>
            </Card>
        </div>
    );
}

function SubOrderCard({
    subOrder,
    waiting,
}: {
    subOrder: SubOrder;
    waiting: boolean;
}) {
    return (
        <Card className="gap-0 py-0">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <div className="flex items-center gap-2">
                    <Store
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                    <h3 className="font-medium">{subOrder.vendor.name}</h3>
                    <span className="text-sm text-muted-foreground">
                        Sub-order #{subOrder.id}
                    </span>
                </div>
                <NotificationStatus
                    notifiedAt={subOrder.notified_at}
                    waiting={waiting}
                />
            </div>
            <ul className="divide-y">
                {subOrder.items.map((item) => (
                    <OrderLine key={item.id} item={item} />
                ))}
            </ul>
            <div className="flex justify-between border-t px-4 py-3 text-sm">
                <span className="text-muted-foreground">Subtotal</span>
                <span className="font-medium tabular-nums">
                    {formatMoney(subOrder.total)}
                </span>
            </div>
        </Card>
    );
}

function NotificationStatus({
    notifiedAt,
    waiting,
}: {
    notifiedAt: string | null;
    waiting: boolean;
}) {
    if (notifiedAt !== null) {
        return (
            <Badge
                variant="secondary"
                className="text-green-700 dark:text-green-400"
            >
                <CircleCheck aria-hidden />
                Vendor notified {formatDateTime(notifiedAt)}
            </Badge>
        );
    }

    return (
        <Badge variant="outline" className="text-muted-foreground">
            {waiting ? <Spinner /> : <BellRing aria-hidden />}
            Notification queued
        </Badge>
    );
}

function OrderLine({ item }: { item: OrderItem }) {
    const { product } = item;

    return (
        <li className="flex items-center gap-4 px-4 py-3">
            {product.image_url === null ? (
                <div className="flex size-12 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                    <ImageOff className="size-5" aria-hidden />
                </div>
            ) : (
                <img
                    src={product.image_url}
                    alt=""
                    className="size-12 shrink-0 rounded-md bg-muted object-cover"
                />
            )}
            <div className="flex-1">
                <p className="leading-snug font-medium">{product.name}</p>
                <p className="text-sm text-muted-foreground tabular-nums">
                    {item.quantity} × {formatMoney(item.unit_price)}
                </p>
            </div>
            <p className="font-semibold tabular-nums">
                {formatMoney(item.line_total)}
            </p>
        </li>
    );
}

function OrderSkeleton() {
    return (
        <Card className="gap-3 p-4" aria-busy>
            <Skeleton className="h-5 w-48" />
            <Skeleton className="h-12 w-full" />
            <Skeleton className="h-12 w-full" />
        </Card>
    );
}

ShowOrder.layout = {
    breadcrumbs: [{ title: 'Shop', href: shop() }],
};
