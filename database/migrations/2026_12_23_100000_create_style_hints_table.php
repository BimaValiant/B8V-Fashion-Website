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
        Schema::create('style_hints', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->string('eyebrow', 100);
            $table->string('title', 160);
            $table->string('category', 40);
            $table->string('category_label', 60);
            $table->string('stylist_name', 80);
            $table->string('model_height', 40)->nullable();
            $table->string('occasion', 120)->nullable();
            $table->text('description');
            $table->string('image', 255);
            $table->string('image_position', 60)->default('object-[50%_22%]');
            $table->json('items');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'category', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('style_hints');
    }
};
