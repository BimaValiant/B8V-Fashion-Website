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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->string('name', 160);
            $table->string('category', 40);
            $table->string('category_label', 60);
            $table->string('keywords', 255)->nullable();
            $table->text('description');
            $table->unsignedInteger('price');
            $table->unsignedInteger('compare_price')->nullable();
            $table->unsignedInteger('limited_offer_price')->nullable();
            $table->timestamp('limited_offer_ends_at')->nullable();
            $table->string('badge', 50)->nullable();
            $table->json('sizes');
            $table->string('chart', 30)->nullable();
            $table->json('model_info')->nullable();
            $table->json('angles')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'category', 'sort_order']);
            $table->index(['is_active', 'limited_offer_ends_at']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 60)->unique();
            $table->string('color', 60);
            $table->string('hex', 20)->default('#141312');
            $table->string('image', 255);
            $table->json('size_stock');
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};
