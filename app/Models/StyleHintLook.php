<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'slug',
    'eyebrow',
    'title',
    'category',
    'category_label',
    'stylist_name',
    'model_height',
    'occasion',
    'description',
    'image',
    'image_position',
    'items',
    'is_active',
    'sort_order',
])]
class StyleHintLook extends Model
{
    protected $table = 'style_hints';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function tableAvailable(): bool
    {
        if (! app()->runningUnitTests()) {
            return Schema::hasTable('style_hints');
        }

        return Schema::hasTable('style_hints');
    }

    public function imageUrl(string $fallback = 'images/lookbook.jpg'): string
    {
        return Catalog::imageUrl($this->image, $fallback);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDefinition(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'eyebrow' => $this->eyebrow,
            'title' => $this->title,
            'category' => $this->category,
            'category_label' => $this->category_label,
            'stylist_name' => $this->stylist_name,
            'model_height' => $this->model_height ?? '',
            'occasion' => $this->occasion ?? '',
            'description' => $this->description,
            'image' => $this->image,
            'image_position' => $this->image_position ?: 'object-[50%_22%]',
            'items' => is_array($this->items) ? $this->items : [],
            'is_active' => (bool) $this->is_active,
        ];
    }
}
