<?php

use App\Models\StyleHintLook;
use App\Support\StyleHint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sync default StyleHint looks to the uniform studio lookbook images and pin coordinates.
     */
    public function up(): void
    {
        if (! Schema::hasTable('style_hints')) {
            return;
        }

        $legacyImages = [
            'images/hero.jpg',
            'images/lookbook.jpg',
            'images/products/straight-leg-jeans.jpg',
            'images/categories/pria.jpg',
            'images/categories/wanita.jpg',
            'images/products/kids-rain-jacket.jpg',
        ];

        foreach (StyleHint::defaultDefinitions() as $definition) {
            $look = StyleHintLook::query()->where('slug', $definition['slug'])->first();

            if ($look === null || ! in_array($look->image, $legacyImages, true)) {
                continue;
            }

            $look->update([
                'image' => $definition['image'],
                'image_position' => $definition['image_position'],
                'items' => $definition['items'],
            ]);
        }
    }

    public function down(): void
    {
        // Non-destructive asset refresh; no rollback required.
    }
};
