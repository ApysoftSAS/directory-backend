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
        Schema::create('banner_sites', function (Blueprint $table) {
            $table->uuid('banner_site_id')->primary();
            $table->string('url')->nullable();
            $table->string('businessName');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('imageUrl')->nullable();
            $table->string('link')->nullable();
            $table->string('type')->nullable(); // mobile / desktop
            $table->boolean('active')->default(true);
            $table->date('startDate')->nullable();
            $table->date('endDate')->nullable();
            $table->integer('priority')->default(0);
            $table->string('tag')->nullable();
            $table->json('location')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banner_sites');
    }
};
