<?php

namespace Database\Factories;

use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'slug' => Str::slug($name),
            'name' => Str::title($name),
            'category' => 'pria',
            'category_label' => 'Pria',
            'keywords' => 'kaos esensial pria',
            'description' => 'Potongan esensial nyaman dengan bahan pilihan untuk aktivitas harian.',
            'price' => 249000,
            'compare_price' => null,
            'limited_offer_price' => null,
            'limited_offer_ends_at' => null,
            'badge' => null,
            'sizes' => ['S', 'M', 'L', 'XL'],
            'chart' => 'top',
            'model_info' => [
                'height' => '176 cm',
                'size_worn' => 'L',
                'summary' => 'Tinggi model 176 cm, mengenakan ukuran L',
            ],
            'angles' => [
                ['key' => 'front', 'label' => 'Tampak depan', 'caption' => 'Siluet penuh.', 'origin' => '50% 50%', 'scale' => 1.0],
            ],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function limitedOffer(int $offerPrice, ?CarbonInterface $endsAt = null): static
    {
        return $this->state(fn (): array => [
            'limited_offer_price' => $offerPrice,
            'limited_offer_ends_at' => $endsAt ?? now()->addDays(3),
        ]);
    }

    public function expiredLimitedOffer(int $offerPrice): static
    {
        return $this->state(fn (): array => [
            'limited_offer_price' => $offerPrice,
            'limited_offer_ends_at' => now()->subHour(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
