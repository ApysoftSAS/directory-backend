<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuentas de los usuarios finales (consumidores).
 *
 * Tabla separada de `users` a proposito. `users` es el personal de la
 * plataforma y los negocios: pocos registros, roles, modulos, panel
 * administrativo. `app_users` son los consumidores: muchos registros, sin
 * roles, con favoritos, bonos y preferencias de notificacion.
 *
 * Mezclarlas obligaria a que cada consulta administrativa filtrara por rol
 * para no arrastrar consumidores, y un descuido en ese filtro expondria la
 * base de usuarios en el panel. Separadas, el aislamiento es estructural y no
 * depende de que nadie olvide un where.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_users', function (Blueprint $table) {
            $table->uuid('app_user_id')->primary();

            // El correo es la llave del usuario y no se puede cambiar.
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();

            $table->string('name');
            $table->string('nickname')->nullable();

            // El celular verificado es el control antifraude del cupon de
            // bienvenida: impide que una misma persona cree varias cuentas con
            // correos distintos para reclamarlo de nuevo.
            $table->string('phone')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            // Nullable: la cuenta puede existir solo con acceso por codigo.
            $table->string('password')->nullable();

            $table->uuid('country_id')->nullable();
            $table->uuid('city_id')->nullable();

            // Ultima ubicacion conocida, para la busqueda por proximidad.
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedSmallInteger('search_radius_km')->default(3);

            $table->enum('status', ['active', 'inactive', 'blocked'])->default('active');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_login_at')->nullable();

            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('country_id')->references('country_id')->on('countries')->nullOnDelete();
            $table->foreign('city_id')->references('city_id')->on('cities')->nullOnDelete();

            $table->index('city_id');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_users');
    }
};
