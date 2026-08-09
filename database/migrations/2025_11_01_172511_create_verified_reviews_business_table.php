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
    Schema::create('verified_review_businesses', function (Blueprint $table) {
    $table->uuid('verified_review_business_id')->primary();
    $table->uuid('business_id'); // 👈 Debe coincidir con Business::primaryKey
    $table->string('user_name');
    $table->string('user_email');
    $table->tinyInteger('rating');
    $table->text('comment')->nullable();
    $table->boolean('verified')->default(false);
    $table->boolean('approved')->default(false);
    $table->json('response')->nullable();

    $table->timestamps();

    // 🔗 Foreign key con UUID
    $table->foreign('business_id')
          ->references('business_id')
          ->on('businesses')
          ->cascadeOnDelete();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
