<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'hero_eyebrow',
    'hero_title',
    'hero_description',
    'hero_image',
    'hero_image_alt',
    'hero_image_position',
    'hero_primary_cta_label',
    'hero_primary_cta_url',
    'hero_secondary_cta_label',
    'hero_secondary_cta_url',
    'lookbook_eyebrow',
    'lookbook_title',
    'lookbook_description',
    'palette_label',
    'palette_items',
    'lookbook_tiles',
    'lookbook_callout_eyebrow',
    'lookbook_callout_text',
    'lookbook_callout_cta_label',
    'lookbook_callout_cta_url',
    'about_eyebrow',
    'about_title',
    'about_description',
    'about_points',
    'arc_product_slugs',
    'lumina_slides',
])]
class LandingPageSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'palette_items' => 'array',
            'lookbook_tiles' => 'array',
            'about_points' => 'array',
            'arc_product_slugs' => 'array',
            'lumina_slides' => 'array',
        ];
    }

    public static function tableAvailable(): bool
    {
        return Schema::hasTable('landing_page_settings');
    }
}
