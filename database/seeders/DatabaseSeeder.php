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
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bv.id'],
            [
                'name' => 'Admin B&V',
                'password' => 'password',
                'is_admin' => true,
            ],
        );

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'is_admin' => false,
            ],
        );

        $this->call([
            ProductSeeder::class,
            RealBrandCatalogSeeder::class,
            ProductReviewSeeder::class,
        ]);
    }
}
