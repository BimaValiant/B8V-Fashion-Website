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
        Schema::create('user_size_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 20);
            $table->unsignedSmallInteger('height');
            $table->unsignedSmallInteger('weight');
            $table->string('body_type', 30)->default('proporsional');
            $table->string('fit_preference', 30)->default('standar');
            $table->timestamps();

            $table->unique(['user_id', 'scope']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_size_profiles');
    }
};
