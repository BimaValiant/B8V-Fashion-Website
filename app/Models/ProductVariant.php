<?php

namespace App\Models;

use App\Support\Catalog;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'sku',
    'color',
    'hex',
    'image',
    'size_stock',
    'stock',
    'sort_order',
])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (): null => Catalog::flushCache());
        static::deleted(fn (): null => Catalog::flushCache());
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stockForSize(string $size): int
    {
        $map = is_array($this->size_stock) ? $this->size_stock : [];

        return max(0, (int) ($map[$size] ?? 0));
    }

    public function decrementSizeStock(string $size, int $quantity): bool
    {
        if ($quantity <= 0) {
            return true;
        }

        $map = is_array($this->size_stock) ? $this->size_stock : [];
        $available = max(0, (int) ($map[$size] ?? 0));

        if ($available < $quantity) {
            return false;
        }

        $map[$size] = $available - $quantity;
        $this->size_stock = $map;
        $this->stock = array_sum(array_map(fn (mixed $qty): int => max(0, (int) $qty), $map));
        $this->save();

        return true;
    }

    public function incrementSizeStock(string $size, int $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        $map = is_array($this->size_stock) ? $this->size_stock : [];
        $map[$size] = max(0, (int) ($map[$size] ?? 0)) + $quantity;
        $this->syncSizeStock($map);
    }

    /**
     * @param  array<string, int|string>  $sizeStock
     */
    public function syncSizeStock(array $sizeStock): void
    {
        $normalized = [];

        foreach ($sizeStock as $size => $qty) {
            $normalized[(string) $size] = max(0, (int) $qty);
        }

        $this->size_stock = $normalized;
        $this->stock = array_sum($normalized);
        $this->save();
    }

    public function imagePath(string $fallback = 'images/hero.jpg'): string
    {
        return Catalog::resolveImagePath($this->image, $fallback);
    }

    public function imageUrl(string $fallback = 'images/hero.jpg'): string
    {
        return Catalog::imageUrl($this->image, $fallback);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_stock' => 'array',
            'stock' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
