# finitione-home-assignment

Home assignment for a job application: multi-vendor order processing with a cheapest-offer pricing engine, built with Laravel 13 and React (Inertia).

## Requirements

- PHP 8.3 or newer (developed on 8.5) and Composer
- Node.js 22 or newer
- SQLite. The database is a file in `database/`, so no database server is needed.

## Setup

```bash
composer setup     # dependencies, .env, app key, migrations, storage link, frontend build
php artisan db:seed  # demo catalog, plus a test user: test@example.com / password
```

## Product images and the storage link

Each product has a single image, stored as one `image_url` column on `products`. There is deliberately no image table or gallery: this is a small project, and one picture per product is enough to make the shop look good.

Product images are stored in `storage/app/public/products` and served at `/storage/products/...`. That URL only works through a symlink from `public/storage` to `storage/app/public`.

`composer setup` creates the link. The link itself isn't committed to git, so **every new environment or deployment needs it created once**:

```bash
php artisan storage:link
```

Without it, every product image returns 404. Image sources and licenses are listed in [CREDITS.md](CREDITS.md).
