<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_page_settings', function (Blueprint $table) {
            $table->json('arc_product_slugs')->nullable()->after('about_points');
            $table->json('lumina_slides')->nullable()->after('arc_product_slugs');
        });
    }

    public function down(): void
    {
        Schema::table('landing_page_settings', function (Blueprint $table) {
            $table->dropColumn(['arc_product_slugs', 'lumina_slides']);
        });
    }
};
