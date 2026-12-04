<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Codigos de un solo uso: acceso sin contrasena y verificacion de celular.
 *
 * Decisiones de seguridad:
 *
 *  - Se guarda el HASH del codigo, no el codigo. Quien lea la base de datos no
 *    puede iniciar sesion como otro usuario.
 *  - `attempts` limita el numero de intentos fallidos por codigo. Sin esto, seis
 *    digitos son un millon de combinaciones que un script agota en minutos.
 *  - `used_at` garantiza el uso unico: un codigo consumido no vuelve a servir
 *    aunque siga dentro de su ventana de cinco minutos.
 *  - `purpose` distingue el codigo de acceso del de verificacion de celular,
 *    para que un codigo emitido para una cosa no sirva para la otra.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_user_verification_codes', function (Blueprint $table) {
            $table->uuid('app_user_verification_code_id')->primary();
            $table->uuid('app_user_id');

            $table->enum('purpose', ['login', 'phone_verification', 'email_verification']);

            $table->string('code_hash');
            $table->string('destination'); // correo o celular al que se envio

            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();

            $table->index(['app_user_id', 'purpose', 'used_at']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_user_verification_codes');
    }
};
