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
        Schema::create('customer_registrations', function (Blueprint $table) {
            $table->uuid('customer_registrations_id')->primary();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('country');
            $table->json('cities');
            $table->json('categories');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_registrations');
    }
};
