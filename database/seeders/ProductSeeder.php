<?php

namespace Database\Seeders;

use App\Support\Catalog;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the baseline B&V catalog into `products` and `product_variants`.
     */
    public function run(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();
    }
}
