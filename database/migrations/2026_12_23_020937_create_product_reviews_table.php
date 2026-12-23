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
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_slug', 150);
            $table->string('reviewer_name', 100);
            $table->unsignedTinyInteger('rating');
            $table->unsignedTinyInteger('fit_score')->nullable();
            $table->string('purchased_size', 50);
            $table->string('purchased_color', 60)->nullable();
            $table->unsignedSmallInteger('reviewer_height')->nullable();
            $table->unsignedSmallInteger('reviewer_weight')->nullable();
            $table->string('title', 120);
            $table->text('comment');
            $table->boolean('is_verified_purchase')->default(false);
            $table->timestamps();

            $table->index(['product_slug', 'created_at']);
            $table->index(['product_slug', 'purchased_size']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
