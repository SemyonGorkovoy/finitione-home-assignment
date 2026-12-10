<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Safe to run again on a seeded database: the test user is only created
     * when missing, and the catalog seeder updates rows in place.
     */
    public function run(): void
    {
        // Not a factory: factories use Faker, which a production install
        // (composer install --no-dev) leaves out.
        if (User::query()->where('email', 'test@example.com')->doesntExist()) {
            (new User)->forceFill([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password', // hashed by the model's cast
                'email_verified_at' => now(),
            ])->save();
        }

        $this->call([CatalogSeeder::class, DiscountRuleSeeder::class]);
    }
}
