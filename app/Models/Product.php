<?php

namespace App\Models;

use App\Support\Catalog;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'slug',
    'name',
    'category',
    'category_label',
    'keywords',
    'description',
    'price',
    'compare_price',
    'limited_offer_price',
    'limited_offer_ends_at',
    'badge',
    'sizes',
    'chart',
    'model_info',
    'angles',
    'is_active',
    'sort_order',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (): null => Catalog::flushCache());
        static::deleted(fn (): null => Catalog::flushCache());
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_slug', 'slug');
    }

    public static function tableAvailable(): bool
    {
        if (! app()->runningUnitTests()) {
            return true;
        }

        return Schema::hasTable('products') && Schema::hasTable('product_variants');
    }

    public function hasActiveLimitedOffer(): bool
    {
        if ($this->limited_offer_ends_at === null || ! $this->limited_offer_ends_at->isFuture()) {
            return false;
        }

        if ($this->limited_offer_price !== null && $this->limited_offer_price < $this->price) {
            return true;
        }

        return $this->compare_price !== null && $this->compare_price > $this->price;
    }

    public function effectivePrice(): int
    {
        if (
            $this->limited_offer_ends_at !== null
            && $this->limited_offer_ends_at->isFuture()
            && $this->limited_offer_price !== null
            && $this->limited_offer_price < $this->price
        ) {
            return (int) $this->limited_offer_price;
        }

        return (int) $this->price;
    }

    public function effectiveComparePrice(): ?int
    {
        if (
            $this->limited_offer_ends_at !== null
            && $this->limited_offer_ends_at->isFuture()
            && $this->limited_offer_price !== null
            && $this->limited_offer_price < $this->price
        ) {
            return max((int) $this->price, (int) ($this->compare_price ?? 0));
        }

        return $this->compare_price !== null ? (int) $this->compare_price : null;
    }

    /**
     * Convert this model and its loaded variants into the storefront array contract.
     *
     * @return array<string, mixed>
     */
    public function toCatalogDefinition(): array
    {
        $isLimitedOffer = $this->hasActiveLimitedOffer();
        $effectivePrice = $this->effectivePrice();
        $effectiveCompare = $this->effectiveComparePrice();
        $badge = $this->badge;

        if ($isLimitedOffer && ($badge === null || $badge === '')) {
            $badge = 'Limited Offer';
        }

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'keywords' => $this->keywords ?? '',
            'name' => $this->name,
            'category' => $this->category,
            'category_label' => $this->category_label,
            'price' => $effectivePrice,
            'base_price' => (int) $this->price,
            'compare_price' => $effectiveCompare,
            'is_limited_offer' => $isLimitedOffer,
            'limited_offer_ends_at' => $isLimitedOffer ? $this->limited_offer_ends_at?->toIso8601String() : null,
            'badge' => $badge,
            'description' => $this->description,
            'sizes' => is_array($this->sizes) && $this->sizes !== [] ? array_values($this->sizes) : ['All Size'],
            'chart' => $this->chart,
            'model_info' => $this->model_info,
            'angles' => is_array($this->angles) ? $this->angles : [],
            'variants' => $this->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'color' => $variant->color,
                'hex' => $variant->hex,
                'sku' => $variant->sku,
                'image' => $variant->image,
                'stock' => (int) $variant->stock,
                'size_stock' => is_array($variant->size_stock) ? $variant->size_stock : [],
            ])->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_price' => 'integer',
            'limited_offer_price' => 'integer',
            'limited_offer_ends_at' => 'datetime',
            'sizes' => 'array',
            'model_info' => 'array',
            'angles' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
