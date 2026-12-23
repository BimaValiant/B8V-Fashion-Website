<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sizeStock = ['S' => 3, 'M' => 5, 'L' => 4, 'XL' => 2];

        return [
            'product_id' => Product::factory(),
            'sku' => 'BV-'.Str::upper(Str::random(6)),
            'color' => 'Black',
            'hex' => '#1c1b1a',
            'image' => 'images/products/oversized-cotton-tee-black',
            'size_stock' => $sizeStock,
            'stock' => array_sum($sizeStock),
            'sort_order' => 0,
        ];
    }
}
