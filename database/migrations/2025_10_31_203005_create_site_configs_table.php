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
        Schema::create('site_configs', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('name');
        $table->string('logo')->nullable();
        $table->string('primary_color')->nullable();
        $table->string('secondary_color')->nullable();
        $table->string('accent_color')->nullable();
        $table->string('background_color')->nullable();
        $table->string('text_color')->nullable();
        $table->string('whatsapp_number')->nullable();
        $table->boolean('active')->default(false);
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_configs');
    }
};
