<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('landing_page_settings', function (Blueprint $table) {
            $table->id();

            // Hero section
            $table->string('hero_eyebrow', 120);
            $table->string('hero_title', 160);
            $table->text('hero_description');
            $table->string('hero_image', 255);
            $table->string('hero_image_alt', 255);
            $table->string('hero_image_position', 60)->default('object-[50%_24%]');
            $table->string('hero_primary_cta_label', 80);
            $table->string('hero_primary_cta_url', 255);
            $table->string('hero_secondary_cta_label', 80)->nullable();
            $table->string('hero_secondary_cta_url', 255)->nullable();

            // Lookbook & Seasonal Palette section
            $table->string('lookbook_eyebrow', 120);
            $table->string('lookbook_title', 160);
            $table->text('lookbook_description');
            $table->string('palette_label', 120);
            $table->json('palette_items');
            $table->json('lookbook_tiles');
            $table->string('lookbook_callout_eyebrow', 120)->nullable();
            $table->text('lookbook_callout_text')->nullable();
            $table->string('lookbook_callout_cta_label', 80)->nullable();
            $table->string('lookbook_callout_cta_url', 255)->nullable();

            // About ("Tentang B&V") section
            $table->string('about_eyebrow', 120);
            $table->string('about_title', 160);
            $table->text('about_description');
            $table->json('about_points');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_page_settings');
    }
};
