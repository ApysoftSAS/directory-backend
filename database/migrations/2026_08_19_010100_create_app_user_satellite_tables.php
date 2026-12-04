<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas satelite del usuario final: intereses, dispositivos, consentimientos
 * y favoritos.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------
        // Categorias de interes
        // ---------------------------------------------------------------
        Schema::create('app_user_categories', function (Blueprint $table) {
            $table->uuid('app_user_category_id')->primary();
            $table->uuid('app_user_id');
            $table->uuid('category_id');
            $table->timestamps();

            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->foreign('category_id')->references('category_id')->on('categories')->cascadeOnDelete();

            $table->unique(['app_user_id', 'category_id']);
        });

        // ---------------------------------------------------------------
        // Dispositivos para notificacion push
        // ---------------------------------------------------------------
        Schema::create('app_user_devices', function (Blueprint $table) {
            $table->uuid('app_user_device_id')->primary();
            $table->uuid('app_user_id');

            // 'app' para la aplicacion movil, 'web' para push del navegador.
            $table->enum('platform', ['app', 'web']);

            // El token de push. Es largo en algunos proveedores, por eso text.
            $table->text('push_token');

            // Hash del token para poder indexarlo y detectar duplicados: los
            // tokens superan la longitud maxima de un indice en MySQL.
            $table->char('push_token_hash', 64);

            $table->string('device_name')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();

            $table->unique(['app_user_id', 'push_token_hash']);
            $table->index(['app_user_id', 'platform', 'active']);
        });

        // ---------------------------------------------------------------
        // Preferencias de notificacion
        // ---------------------------------------------------------------
        Schema::create('app_user_preferences', function (Blueprint $table) {
            $table->uuid('app_user_preference_id')->primary();
            $table->uuid('app_user_id');

            $table->boolean('accepts_app_push')->default(true);
            $table->boolean('accepts_web_push')->default(false);
            $table->boolean('accepts_email')->default(true);

            // Atajo para "no quiero nada". Se evalua antes que los canales
            // individuales, de modo que activarlo silencia todo lo promocional
            // sin tener que apagar cada casilla.
            $table->boolean('opted_out')->default(false);

            $table->timestamps();

            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->unique('app_user_id');
        });

        // ---------------------------------------------------------------
        // Registro de consentimiento (Ley 1581 de 2012)
        // ---------------------------------------------------------------
        //
        // Tabla de solo insercion: nunca se actualiza ni se borra una fila.
        // Otorgar y revocar generan registros distintos, de modo que se puede
        // reconstruir el estado del consentimiento en cualquier fecha pasada.
        // Una columna booleana en app_users no permitiria demostrar cuando se
        // dio el permiso ni bajo que version de los terminos.
        Schema::create('app_user_consents', function (Blueprint $table) {
            $table->uuid('app_user_consent_id')->primary();
            $table->uuid('app_user_id');

            $table->enum('channel', ['app_push', 'web_push', 'email', 'terms', 'geolocation']);
            $table->enum('action', ['granted', 'revoked']);

            $table->string('terms_version')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('source')->nullable(); // registro, perfil, enlace de baja

            $table->timestamps();

            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->index(['app_user_id', 'channel', 'created_at']);
        });

        // ---------------------------------------------------------------
        // Favoritos
        // ---------------------------------------------------------------
        Schema::create('favorites', function (Blueprint $table) {
            $table->uuid('favorite_id')->primary();
            $table->uuid('app_user_id');
            $table->uuid('business_id');
            $table->timestamps();

            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();

            $table->unique(['app_user_id', 'business_id']);

            // La segmentacion de bonos consulta "quienes tienen en favoritos
            // este negocio", asi que el indice va por business_id.
            $table->index('business_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('app_user_consents');
        Schema::dropIfExists('app_user_preferences');
        Schema::dropIfExists('app_user_devices');
        Schema::dropIfExists('app_user_categories');
    }
};
