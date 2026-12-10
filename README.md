# finitione-home-assignment

[![tests](https://github.com/SemyonGorkovoy/finitione-home-assignment/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/SemyonGorkovoy/finitione-home-assignment/actions/workflows/tests.yml)

**Live demo:** https://finitione-home-assignment-production-mtf90o.laravel.cloud/shop (log in as **test@example.com / password**). Deployed by CI/CD: every merge to `main` that passes GitHub Actions is released on Laravel Cloud (see [CI/CD](#cicd)). `main` is protected by a GitHub ruleset: no direct or force pushes, so every change arrives through a pull request that passes `ci`.

Multi-vendor order processing with cheapest-offer pricing and a discount rule engine. Laravel 13, React 19, Inertia v3, TypeScript. Task: [SPEC.md](SPEC.md).

Each product goes to its cheapest vendor, each line gets its best discount, and the order splits into one sub-order per vendor, each with a queued `NotifyVendorJob`.

## Requirements

PHP 8.3+ with Composer, Node.js 22+ with npm, and SQLite (a file, no server needed).

## Local setup

```bash
composer install
cp .env.example .env             # set APP_URL to the address you'll open, e.g. http://127.0.0.1:8000
php artisan key:generate
php artisan migrate --seed       # creates database/database.sqlite and demo data
npm install
npm run build
```

Run it:

```bash
composer run dev                 # php artisan serve + queue:listen + npm run dev
```

Guests can browse and fill the cart. To order, log in as **test@example.com / password** (pre-filled). It's the only account: sign-up, password reset and profile changes are switched off (see [Design notes](#design-notes)). Without the queue worker, vendor notifications stay "queued".

## Things to try

1. **Shop:** cheapest offer per product. More products load as you scroll, 6 at a time, and the category badges on top filter the list (try two at once, then Back). "Designing Data-Intensive Applications" shows the tie-break (same price, lowest vendor id wins).
2. **Discounts:** a Home & Kitchen product gets 10% off; any line of 5+ gets 15% off. The best one wins, no stacking.
3. **Review order:** lines grouped by vendor, as the sub-orders will be. Guests log in from a dialog without leaving the page.
4. **Order page:** each sub-order flips from "Notification queued" to "Vendor notified" once its `NotifyVendorJob` has run. Locally the job logs to `storage/logs/laravel.log`; on the live demo logs go to Laravel Cloud's log viewer, so the status on the order page is the visible proof.
5. **Loyalty:** from your fourth order, 5% off lines with no better deal. Logged-in customers only.

## CI/CD

[GitHub Actions](.github/workflows/tests.yml) runs on every push and pull request:

1. **`ci`** builds the app from a fresh checkout (`composer setup`) and runs `composer ci:check`: formatting and lint (`vp check`), TypeScript, Pint, PHPStan level 7 and the Pest suite.
2. **`deploy`** runs only for pushes to `main`, and only if `ci` passed. It calls a [Laravel Cloud](https://cloud.laravel.com) deploy hook (repository secret `LARAVEL_CLOUD_DEPLOY_HOOK`) with the commit hash, so Cloud releases exactly the commit that was tested. Cloud's own push-to-deploy is off, so a failing commit never goes live.

Laravel Cloud builds and runs the app:

- **Build:** `composer install --no-dev`, `npm ci`, `npm run build:ssr`, `php artisan optimize`
- **Deploy:** `php artisan migrate --force`, `php artisan db:seed --force` (the seeders are idempotent)
- **Runtime:** MySQL 8.4, Inertia SSR, and one `queue:work` background process for `NotifyVendorJob`. Logs go to stderr (Cloud's Logs page).

## Switching discounts on and off

Each discount type has a [Pennant](https://laravel.com/docs/pennant) flag:

| Discount type | Flag                 | Class                            | Default for new customers           |
| ------------- | -------------------- | -------------------------------- | ----------------------------------- |
| Category      | `category-discounts` | `App\Features\CategoryDiscounts` | `DISCOUNTS_CATEGORY_ENABLED` (true) |
| Quantity      | `quantity-discounts` | `App\Features\QuantityDiscounts` | `DISCOUNTS_QUANTITY_ENABLED` (true) |
| Loyalty       | `loyalty-discounts`  | `App\Features\LoyaltyDiscounts`  | `DISCOUNTS_LOYALTY_ENABLED` (true)  |

Pennant stores each customer's value in the `features` table the first time their cart is priced; guests share one value. The `DISCOUNTS_*_ENABLED` default only applies to customers who have no stored value yet.

Run the commands below from the app's directory, or on Laravel Cloud as a one-off command on the environment. A change applies from the customer's next cart quote.

### Emergency: switch one type off for everyone, now

No deploy needed. This overwrites every stored value, guests included:

```bash
php artisan tinker --execute="Laravel\Pennant\Feature::deactivateForEveryone(App\Features\CategoryDiscounts::class)"
php artisan tinker --execute="Laravel\Pennant\Feature::deactivateForEveryone(App\Features\QuantityDiscounts::class)"
php artisan tinker --execute="Laravel\Pennant\Feature::deactivateForEveryone(App\Features\LoyaltyDiscounts::class)"
```

Back on for everyone: the same with `activateForEveryone`.

A customer whose flag has never been checked still starts from the default, so make the switch last:

1. Set the type's `DISCOUNTS_*_ENABLED` to `false` (in Cloud: Settings → Environment variables).
2. Redeploy, since the config is cached at build time.
3. Clear the stored values so everyone picks up the new default: `php artisan pennant:purge category-discounts` (or `quantity-discounts`, `loyalty-discounts`).

### One customer

Replace the email address with the customer's:

```bash
php artisan tinker --execute="Laravel\Pennant\Feature::for(App\Models\User::where('email', 'customer@example.com')->first())->deactivate(App\Features\CategoryDiscounts::class)"
php artisan tinker --execute="Laravel\Pennant\Feature::for(App\Models\User::where('email', 'customer@example.com')->first())->deactivate(App\Features\QuantityDiscounts::class)"
php artisan tinker --execute="Laravel\Pennant\Feature::for(App\Models\User::where('email', 'customer@example.com')->first())->deactivate(App\Features\LoyaltyDiscounts::class)"
```

Back on: the same with `activate`. To check a customer's value:

```bash
php artisan tinker --execute="dump(Laravel\Pennant\Feature::for(App\Models\User::where('email', 'customer@example.com')->first())->active(App\Features\CategoryDiscounts::class))"
```

## Deployment on your own server

On a Linux server with PHP-FPM, nginx and Supervisor:

```bash
git clone <repository-url> /var/www/finitione && cd /var/www/finitione
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate   # then edit .env, see below
npm ci && npm run build:ssr      # needs PHP and .env: the build generates typed routes
php artisan migrate --force
php artisan db:seed --force      # optional demo data, including the one shared account
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache database
```

`.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain` (the API uses the session cookie, so it must match the browser's host), and `SESSION_SECURE_COOKIE=true` with HTTPS. Sessions, cache and queue use the database, so no Redis is needed.

nginx: document root `public/`, everything else to `index.php`, as in [Laravel's deployment guide](https://laravel.com/docs/deployment#nginx).

Supervisor keeps the queue worker and the SSR server running:

```ini
[program:finitione-queue]
command=php /var/www/finitione/artisan queue:work --tries=3
user=www-data
autorestart=true

[program:finitione-ssr]
command=php /var/www/finitione/artisan inertia:start-ssr
user=www-data
autorestart=true
```

If the SSR server is down, pages render in the browser instead.

To update:

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build:ssr
php artisan migrate --force && php artisan optimize
php artisan queue:restart && php artisan inertia:stop-ssr   # Supervisor restarts both
php artisan up
```

## Spec → code

| Requirement                          | Where                                                                                                                                   |
| ------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------- |
| Cart input                           | `POST /api/cart/quote`, `POST /api/checkout` ([CartRequest](app/Http/Requests/CartRequest.php))                                         |
| Lowest price per product             | [LowestPriceResolver](app/Services/Pricing/LowestPriceResolver.php)                                                                     |
| Discount rules, resolved dynamically | [DiscountEngine](app/Services/Discounts/DiscountEngine.php), rules tagged in [AppServiceProvider](app/Providers/AppServiceProvider.php) |
| Order and sub-orders per vendor      | [PlaceOrder](app/Actions/Orders/PlaceOrder.php)                                                                                         |
| `NotifyVendorJob` per sub-order      | [NotifyVendorJob](app/Jobs/NotifyVendorJob.php)                                                                                         |
| `DiscountRuleInterface` and rules    | [app/Services/Discounts](app/Services/Discounts) (category, quantity, loyalty)                                                          |
| Frontend                             | [resources/js/pages](resources/js/pages): `shop`, `cart`, `checkout`, `orders/show`                                                     |
| Tests                                | [tests/Feature](tests/Feature), 155 Pest tests                                                                                          |

## Design notes

- **Pricing:** prices live only in `offers` (vendor × product). Lowest price wins, ties go to the lowest vendor id. The client never sends prices; checkout re-prices on the server.
- **Money:** `decimal(10,2)` columns, `BigDecimal` arithmetic, two-decimal strings in the API. The frontend only formats.
- **Cart:** product ids and quantities in localStorage. The server prices it on request with the same code as checkout, so the review and the order can't disagree.
- **Checkout:** one transaction. Items snapshot price and discount. Jobs use `ShouldQueueAfterCommit`, so a rolled-back order notifies no one.
- **Discounts:** a rule type is a class, a deal is a row in `discount_rules` (JSON settings), so a new deal needs no code. Each line takes its single best discount, applied after the vendor is picked. Each rule type has a [Pennant](https://laravel.com/docs/pennant) flag (see [Switching discounts on and off](#switching-discounts-on-and-off)).
- **Product list:** paginated, 6 per page, ordered by name then id so pages never overlap, optionally filtered by category (`?categories[]=N`). Only the products on the requested page are priced. [ProductListings](app/Queries/ProductListings.php) builds a page for both the JSON API (`GET /api/products`) and the shop page, which gets it as an Inertia [infinite-scroll prop](https://inertiajs.com/infinite-scroll): the server renders the first page, and `<InfiniteScroll>` appends the next one as you reach the end. The category badges load from `GET /api/categories`; each filter change is an Inertia visit, so the filter lives in the URL and Back undoes it.
- **Performance:** a quote is 7 queries whatever the cart size (tested with 2 vs 40 lines). The product list reads its page straight off an index: `products (name, id)` for all products and `(product_category_id, name, id)` for one category, so neither sorts the table. With several categories only the matching products are sorted. "Has an offer" and the cheapest offer come from the `offers (product_id, price, vendor_id)` index.
- **Auth:** session cookie, no tokens. Products, categories and quotes are public (rate-limited); checkout and orders need a login.
- **One shared account:** the demo is public, so nobody can create, change or delete an account. Registration, password reset, two-factor and passkeys are off in Fortify, and Settings has no profile, password or delete routes, only a read-only profile and Appearance. [AccountLockdownTest](tests/Feature/Settings/AccountLockdownTest.php) fails if any of it comes back.

## Checks

```bash
php artisan test --compact
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
npm run types:check
npm run check
```

## Out of scope

Payments, stock, shipping, vendor screens, and an admin screen for deals. Image credits: [CREDITS.md](CREDITS.md).
