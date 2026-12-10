/**
 * Shapes of the shop's JSON API (routes/api.php). Every endpoint wraps its
 * payload in `data`.
 */

/** An amount as the API sends it: a string with two decimals, e.g. "21.50". */
export type Money = string;

export type ApiResource<T> = {
    data: T;
};

/** The `meta` Laravel adds to a paginated resource collection. */
export type PageMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    /** Position of the page's first and last item, or null on an empty page. */
    from: number | null;
    to: number | null;
};

/**
 * One page of a list: what `GET /api/products?page=N` sends, and the shop
 * page's `products` prop.
 */
export type Paginated<T> = ApiResource<T[]> & {
    meta: PageMeta;
};

/** GET /api/categories: a category with products on sale, and how many. */
export type CategorySummary = {
    id: number;
    name: string;
    products_count: number;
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

/** The one discount a line gets: discounts never stack. */
export type LineDiscount = {
    /** The deal's name, e.g. "10% off Home & Kitchen". */
    name: string;
    amount: Money;
};

/**
 * Amounts before discounts (`subtotal`), the discounts, and what is paid
 * (`total`). All three come from the server; the browser never adds them.
 */
export type Totals = {
    subtotal: Money;
    /** Null when nothing is discounted, like a line's `discount`. */
    discount_total: Money | null;
    total: Money;
};

/** A priced line. `subtotal` is before the discount, `line_total` after it. */
export type PricedLine = {
    product: ProductSummary;
    quantity: number;
    unit_price: Money;
    subtotal: Money;
    discount: LineDiscount | null;
    line_total: Money;
};

export type CartQuoteLine = PricedLine & {
    vendor: VendorSummary;
};

/** A winning vendor's share of the cart: the sub-order checkout would create. */
export type CartQuoteVendor = Totals & {
    vendor: VendorSummary;
};

/** POST /api/cart/quote */
export type CartQuote = Totals & {
    lines: CartQuoteLine[];
    /** Each vendor once, in the order they first appear in `lines`. */
    vendors: CartQuoteVendor[];
};

export type OrderItem = PricedLine & {
    id: number;
};

export type SubOrder = Totals & {
    id: number;
    vendor: VendorSummary;
    /** ISO 8601, or null until the vendor notification job has run. */
    notified_at: string | null;
    items: OrderItem[];
};

/** POST /api/checkout and GET /api/orders/{order} */
export type Order = Totals & {
    id: number;
    created_at: string | null;
    sub_orders: SubOrder[];
};
