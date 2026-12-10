<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds a fixed demo catalog: four vendors, four categories and eighteen
 * products (three pages of the shop).
 *
 * Most products are sold by two or three vendors at different prices, so the
 * cheapest-offer logic has something to choose between. "Designing
 * Data-Intensive Applications" has a price tie, to show the tie-break.
 * Re-running the seeder updates rows in place instead of duplicating them.
 *
 * Product images are static files in public/images/products, named after the
 * product's slug (e.g. wireless-mouse.jpg), and served from /images/products.
 */
class CatalogSeeder extends Seeder
{
    /**
     * Vendors, keyed by the handle the product offers use below.
     *
     * @var array<string, array{name: string, email: string}>
     */
    private const VENDORS = [
        'northwind' => ['name' => 'Northwind Supply', 'email' => 'orders@northwind.test'],
        'bluecart' => ['name' => 'BlueCart Wholesale', 'email' => 'sales@bluecart.test'],
        'pinecrest' => ['name' => 'Pinecrest Goods', 'email' => 'hello@pinecrest.test'],
        'urbanbyte' => ['name' => 'UrbanByte Electronics', 'email' => 'vendors@urbanbyte.test'],
    ];

    /**
     * Products by category, each with its offers as vendor handle => price.
     *
     * @var array<string, list<array{name: string, description: string, offers: array<string, string>}>>
     */
    private const CATALOG = [
        'Electronics' => [
            ['name' => 'Wireless Mouse', 'description' => 'Ergonomic 2.4 GHz mouse with a silent click.', 'offers' => ['northwind' => '24.99', 'bluecart' => '23.00', 'urbanbyte' => '21.50']],
            ['name' => 'USB-C Charger 65W', 'description' => 'Compact GaN charger for laptops and phones.', 'offers' => ['bluecart' => '42.50', 'urbanbyte' => '39.00']],
            ['name' => 'Noise-Cancelling Headphones', 'description' => 'Over-ear headphones with 30 hours of battery.', 'offers' => ['urbanbyte' => '149.99']],
            ['name' => 'Mechanical Keyboard', 'description' => 'Tenkeyless keyboard with hot-swappable tactile switches.', 'offers' => ['northwind' => '89.00', 'urbanbyte' => '84.50']],
            ['name' => 'Portable SSD 1TB', 'description' => 'Pocket-sized USB-C drive, up to 1,050 MB/s.', 'offers' => ['northwind' => '97.50', 'bluecart' => '99.00', 'urbanbyte' => '94.99']],
        ],
        'Books' => [
            ['name' => 'The Pragmatic Programmer', 'description' => '20th anniversary edition.', 'offers' => ['bluecart' => '35.99', 'pinecrest' => '38.00']],
            ['name' => 'Clean Code', 'description' => 'A handbook of agile software craftsmanship.', 'offers' => ['pinecrest' => '31.50']],
            ['name' => 'Designing Data-Intensive Applications', 'description' => 'The big ideas behind reliable, scalable systems.', 'offers' => ['northwind' => '47.00', 'bluecart' => '44.90', 'pinecrest' => '44.90']],
            ['name' => 'Refactoring', 'description' => 'Improving the design of existing code, 2nd edition.', 'offers' => ['bluecart' => '46.50', 'pinecrest' => '44.00']],
        ],
        'Home & Kitchen' => [
            ['name' => "Chef's Knife 8\"", 'description' => 'High-carbon stainless steel blade.', 'offers' => ['northwind' => '59.00', 'pinecrest' => '54.75']],
            ['name' => 'French Press 1L', 'description' => 'Borosilicate glass with a steel frame.', 'offers' => ['northwind' => '29.99', 'bluecart' => '27.40']],
            ['name' => 'Cast Iron Skillet', 'description' => 'Pre-seasoned 10-inch skillet.', 'offers' => ['northwind' => '34.50']],
            ['name' => 'Pour-Over Coffee Kettle', 'description' => 'Gooseneck spout for a slow, even pour. 1 litre.', 'offers' => ['northwind' => '41.00', 'pinecrest' => '39.90']],
            ['name' => 'Bamboo Cutting Board', 'description' => 'Large board with a juice groove.', 'offers' => ['northwind' => '22.50', 'bluecart' => '21.75']],
        ],
        'Sports & Outdoors' => [
            ['name' => 'Yoga Mat', 'description' => '6 mm non-slip mat with a carry strap.', 'offers' => ['northwind' => '18.49', 'bluecart' => '19.99', 'pinecrest' => '22.00']],
            ['name' => 'Insulated Water Bottle', 'description' => 'Keeps drinks cold for 24 hours.', 'offers' => ['northwind' => '16.00', 'bluecart' => '15.25']],
            ['name' => 'Camping Lantern', 'description' => 'Rechargeable LED lantern, 500 lumens.', 'offers' => ['pinecrest' => '28.00', 'urbanbyte' => '26.90']],
            ['name' => 'Trekking Poles', 'description' => 'Collapsible aluminium poles with cork grips, sold as a pair.', 'offers' => ['pinecrest' => '49.00']],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vendors = [];

        foreach (self::VENDORS as $handle => $attributes) {
            $vendors[$handle] = Vendor::updateOrCreate(
                ['email' => $attributes['email']],
                ['name' => $attributes['name']],
            );
        }

        foreach (self::CATALOG as $categoryName => $products) {
            $category = ProductCategory::firstOrCreate(['name' => $categoryName]);

            foreach ($products as $data) {
                $product = Product::updateOrCreate(
                    ['name' => $data['name']],
                    [
                        'product_category_id' => $category->id,
                        'description' => $data['description'],
                        'image_url' => $this->imageUrlFor($data['name']),
                    ],
                );

                foreach ($data['offers'] as $handle => $price) {
                    $product->offers()->updateOrCreate(
                        ['vendor_id' => $vendors[$handle]->id],
                        ['price' => $price],
                    );
                }
            }
        }
    }

    /**
     * The public path of the product's image, if one has been added.
     */
    private function imageUrlFor(string $productName): ?string
    {
        $slug = Str::slug($productName);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            if (is_file(public_path("images/products/{$slug}.{$extension}"))) {
                return "/images/products/{$slug}.{$extension}";
            }
        }

        return null;
    }
}
