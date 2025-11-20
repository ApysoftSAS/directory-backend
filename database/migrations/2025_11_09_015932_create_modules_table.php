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
        Schema::create('modules', function (Blueprint $table) {
            $table->uuid('module_id')->primary(); // UUID como clave primaria
            $table->string('name', 100);
            $table->string('url', 255)->nullable(); // puede ser null si el módulo no tiene ruta
            $table->string('type', 50)->default('private'); // tipo del módulo
            $table->boolean('active')->default(true); // estado del módulo
            $table->timestamps(); // created_at y updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
