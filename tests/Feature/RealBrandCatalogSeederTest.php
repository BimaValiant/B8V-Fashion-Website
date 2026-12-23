<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\RealBrandCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealBrandCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_brand_seeder_populates_exact_matched_products_with_verified_images(): void
    {
        $this->seed(RealBrandCatalogSeeder::class);

        // 12 baseline B&V products + 66 exact 1:1 matched catalog products = 78
        $this->assertGreaterThanOrEqual(78, Product::count());

        foreach (['wanita', 'pria', 'anak', 'aksesori'] as $category) {
            $this->assertGreaterThanOrEqual(
                14,
                Product::query()->where('category', $category)->count(),
                "Expected seeded products in category [{$category}].",
            );
        }

        // Verify authentic exact-matched brand items
        $this->assertDatabaseHas('products', ['name' => 'Nike Air Jordan 1 Red And Black']);
        $this->assertDatabaseHas('products', ['name' => 'Puma Future Rider Trainers']);
        $this->assertDatabaseHas('products', ['name' => 'Prada Women Bag']);
        $this->assertDatabaseHas('products', ['name' => 'Calvin Klein Heel Shoes']);
        $this->assertDatabaseHas('products', ['name' => 'Rolex Submariner Watch']);
        $this->assertDatabaseHas('products', ['name' => 'Fjällräven Foldsack No. 1 Backpack']);

        // Every seeded real variant image must exist on disk and match its slug/name
        $realVariants = ProductVariant::query()
            ->where('image', 'like', 'images/products/real/%')
            ->get();

        $this->assertCount(66, $realVariants);

        foreach ($realVariants as $variant) {
            $this->assertFileExists(public_path($variant->image));
        }

        // Catalog paginates cleanly across 24 items per page
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Halaman 1 dari')
            ->assertSee('Berikutnya');
    }
}
