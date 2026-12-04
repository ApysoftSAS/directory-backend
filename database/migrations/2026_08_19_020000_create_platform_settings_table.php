<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuracion de plataforma administrable por el SuperAdmin.
 *
 * Reemplaza la necesidad de tocar el .env y redesplegar cada vez que cambia
 * una credencial o un umbral. Cubre el proveedor de SMS, los topes de
 * saturacion de notificaciones y los parametros operativos de los bonos.
 *
 * Decisiones:
 *
 *  - `value` es texto y `type` dice como interpretarlo. Una tabla por tipo
 *    seria mas estricta pero obligaria a migrar el esquema cada vez que se
 *    agrega un ajuste, que es justo lo que se quiere evitar.
 *
 *  - `is_encrypted` marca los valores que se cifran en reposo (tokens y
 *    claves de proveedor). Sin esto, un volcado de la base entrega las
 *    credenciales del proveedor de SMS en texto plano.
 *
 *  - `is_secret` controla la lectura: un valor secreto nunca se devuelve al
 *    panel, solo se informa si esta definido o no. Se puede sobrescribir,
 *    nunca consultar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->uuid('platform_setting_id')->primary();

            // sms, notifications, coupons, general
            $table->string('group', 60);
            $table->string('key', 120);

            $table->text('value')->nullable();

            // string, integer, boolean, json
            $table->string('type', 20)->default('string');

            $table->boolean('is_encrypted')->default(false);
            $table->boolean('is_secret')->default(false);

            $table->string('label')->nullable();
            $table->text('description')->nullable();

            $table->uuid('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['group', 'key']);
            $table->index('group');

            $table->foreign('updated_by')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
