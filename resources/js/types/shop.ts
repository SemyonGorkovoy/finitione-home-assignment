/**
 * Shapes of the shop's JSON API (routes/api.php). Every endpoint wraps its
 * payload in `data`.
 */

/** An amount as the API sends it: a string with two decimals, e.g. "21.50". */
export type Money = string;

export type ApiResource<T> = {
    data: T;
};

export type VendorSummary = {
    id: number;
    name: string;
};

export type ProductSummary = {
    id: number;
    name: string;
    image_url: string | null;
};

/** GET /api/products: a product with its cheapest offer. */
export type ProductListing = ProductSummary & {
    description: string | null;
    category: {
        id: number;
        name: string;
    };
    cheapest_offer: {
        vendor: VendorSummary;
        price: Money;
    };
    other_vendors_count: number;
};

/** One line of the browser's cart, and of the quote and checkout bodies. */
export type CartItem = {
    product_id: number;
    quantity: number;
};

export type CartQuoteLine = {
    product: ProductSummary;
    vendor: VendorSummary;
    quantity: number;
    unit_price: Money;
    line_total: Money;
};

/** A winning vendor's share of the cart: the sub-order checkout would create. */
export type CartQuoteVendor = {
    vendor: VendorSummary;
    subtotal: Money;
};

/** POST /api/cart/quote */
export type CartQuote = {
    lines: CartQuoteLine[];
    /** Each vendor once, in the order they first appear in `lines`. */
    vendors: CartQuoteVendor[];
    total: Money;
};

export type OrderItem = {
    id: number;
    product: ProductSummary;
    quantity: number;
    unit_price: Money;
    line_total: Money;
};

export type SubOrder = {
    id: number;
    vendor: VendorSummary;
    total: Money;
    /** ISO 8601, or null until the vendor notification job has run. */
    notified_at: string | null;
    items: OrderItem[];
};

/** POST /api/checkout and GET /api/orders/{order} */
export type Order = {
    id: number;
    total: Money;
    created_at: string | null;
    sub_orders: SubOrder[];
};
