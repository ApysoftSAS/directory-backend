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
        Schema::create('plan_discounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('plan_id');
            $table->unsignedInteger('months');
            $table->enum('discount_type', ['percentage', 'fixed']);
            $table->decimal('discount_value', 8, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['plan_id', 'months']);
            $table->foreign('plan_id')
                ->references('plan_id')
                ->on('plans')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_discounts');
    }
};
