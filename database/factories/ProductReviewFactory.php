<?php

namespace Database\Factories;

use App\Models\ProductReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductReview>
 */
class ProductReviewFactory extends Factory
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
            'reviewer_name' => fake()->name(),
            'rating' => 5,
            'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
            'purchased_size' => 'M',
            'purchased_color' => 'White',
            'reviewer_height' => 170,
            'reviewer_weight' => 64,
            'title' => 'Nyaman dipakai seharian',
            'comment' => 'Bahannya adem, jahitan rapi, dan potongannya jatuh pas sesuai panduan ukuran.',
            'is_verified_purchase' => false,
        ];
    }

    public function forProduct(string $slug, string $size = 'M', ?string $color = null): static
    {
        return $this->state(fn (): array => [
            'product_slug' => $slug,
            'purchased_size' => $size,
            'purchased_color' => $color,
        ]);
    }

    public function withBodyMeasurements(int $height, int $weight): static
    {
        return $this->state(fn (): array => [
            'reviewer_height' => $height,
            'reviewer_weight' => $weight,
        ]);
    }

    public function withoutBodyMeasurements(): static
    {
        return $this->state(fn (): array => [
            'reviewer_height' => null,
            'reviewer_weight' => null,
        ]);
    }

    public function feelsTooSmall(): static
    {
        return $this->state(fn (): array => [
            'fit_score' => ProductReview::FIT_TOO_SMALL,
        ]);
    }

    public function feelsSlightlySmall(): static
    {
        return $this->state(fn (): array => [
            'fit_score' => ProductReview::FIT_SLIGHTLY_SMALL,
        ]);
    }

    public function feelsTrueToSize(): static
    {
        return $this->state(fn (): array => [
            'fit_score' => ProductReview::FIT_TRUE_TO_SIZE,
        ]);
    }

    public function feelsSlightlyLarge(): static
    {
        return $this->state(fn (): array => [
            'fit_score' => ProductReview::FIT_SLIGHTLY_LARGE,
        ]);
    }

    public function feelsTooLarge(): static
    {
        return $this->state(fn (): array => [
            'fit_score' => ProductReview::FIT_TOO_LARGE,
        ]);
    }

    public function withoutFitScore(): static
    {
        return $this->state(fn (): array => [
            'fit_score' => null,
        ]);
    }

    public function verifiedPurchase(): static
    {
        return $this->state(fn (): array => [
            'is_verified_purchase' => true,
        ]);
    }
}
