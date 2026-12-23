<?php

namespace Database\Factories;

use App\Models\RestockNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RestockNotification>
 */
class RestockNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'product_slug' => 'oversized-cotton-tee',
            'sku' => 'BV-TEE-BLK',
            'color' => 'Black',
            'size' => 'XL',
            'email' => fake()->unique()->safeEmail(),
            'notified_at' => null,
        ];
    }

    public function forVariant(string $slug, string $sku, string $color, string $size): static
    {
        return $this->state(fn (): array => [
            'product_slug' => $slug,
            'sku' => $sku,
            'color' => $color,
            'size' => $size,
        ]);
    }

    public function notified(): static
    {
        return $this->state(fn (): array => [
            'notified_at' => now(),
        ]);
    }
}
