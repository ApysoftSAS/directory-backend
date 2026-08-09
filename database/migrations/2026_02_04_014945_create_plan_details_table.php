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
        Schema::create('plan_details', function (Blueprint $table) {
            $table->uuid('plan_details_id')->primary();
            $table->uuid('plan_id'); // Relación con la tabla plans
            $table->string('feature_name');
            $table->text('description')->nullable();
            $table->boolean('status')->default(true); // Por defecto activo
            $table->timestamps();
            $table->foreign('plan_id')->references('plan_id')->on('plans')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_details');
    }
};
