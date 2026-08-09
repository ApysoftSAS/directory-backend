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
        Schema::create('plans', function (Blueprint $table) {
            $table->uuid('plan_id')->primary();
            $table->string('name'); // Free, Premium, Gold
            $table->decimal('price', 10, 2); // 0, 30.000, 50.000   
            $table->decimal('tax_percentage', 5, 2)->nullable(); // Por si queremos aplicar un impuesto específico al plan, aunque Wompi no lo maneje directamente
            $table->boolean('tax_included')->default(false); // Para saber si el precio ya incluye impuestos o si se deben sumar
            $table->integer('duration_days'); // 30, 365
            $table->boolean('featured')->default(false);
            $table->json('benefits')->nullable();
            $table->boolean('visible')->default(false);
            $table->boolean('status')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
