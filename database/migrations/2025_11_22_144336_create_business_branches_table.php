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
        Schema::create('business_branches', function (Blueprint $table) {
            $table->uuid('business_branches_id')->primary();
            $table->string('name');
            $table->uuid('business_id');
            $table->foreign('business_id')       
                ->references('business_id')   
                ->on('businesses')            
                ->cascadeOnDelete();
            $table->string('address')->nullable();
            $table->uuid('city_id');
            $table->uuid('country_id');
            $table->foreign('city_id')
                ->references('city_id')
                ->on('cities')
                ->cascadeOnDelete();
            $table->foreign('country_id')
                ->references('country_id')
                ->on('countries')
                ->cascadeOnDelete();
            $table->string('phone1')->nullable();
            $table->string('phone2')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->json('images')->nullable();
            $table->boolean('status')->default(false);
            $table->json('schedule')->nullable();
            $table->json('social_media')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_branches');
    }
};
