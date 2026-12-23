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
        Schema::create('restock_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_slug', 150);
            $table->string('sku', 50);
            $table->string('color', 60);
            $table->string('size', 50);
            $table->string('email', 150);
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['product_slug', 'sku', 'size', 'notified_at'], 'restock_product_variant_pending_idx');
            $table->index(['email', 'notified_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restock_notifications');
    }
};
