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
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('refunded_amount')->default(0)->after('total');
            $table->timestamp('refunded_at')->nullable()->after('paid_at');
        });

        Schema::table('order_return_requests', function (Blueprint $table) {
            $table->unsignedInteger('refund_amount')->nullable()->after('status');
            $table->string('refund_status', 30)->nullable()->after('refund_amount');
            $table->string('refund_method', 50)->nullable()->after('refund_status');
            $table->string('refund_reference', 80)->nullable()->after('refund_method');
            $table->json('refund_payload')->nullable()->after('refund_reference');
            $table->timestamp('refunded_at')->nullable()->after('refund_payload');

            $table->index('refund_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_return_requests', function (Blueprint $table) {
            $table->dropIndex(['refund_status']);
            $table->dropColumn([
                'refund_amount',
                'refund_status',
                'refund_method',
                'refund_reference',
                'refund_payload',
                'refunded_at',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'refunded_amount',
                'refunded_at',
            ]);
        });
    }
};
