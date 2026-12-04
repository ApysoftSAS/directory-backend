<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extiende business_subscriptions con la maquina de estados del documento
 * funcional y agrega los estados del negocio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_subscriptions', function (Blueprint $table) {
            // Reemplaza el booleano 'active' con un enum de estados.
            $table->enum('status', [
                'active', 'payment_failed', 'grace', 'suspended', 'cancelled',
            ])->default('active')->after('active');

            $table->unsignedTinyInteger('retry_count')->default(0)->after('status');
            $table->timestamp('grace_ends_at')->nullable()->after('retry_count');
            $table->timestamp('suspended_at')->nullable()->after('grace_ends_at');
            $table->timestamp('cancelled_at')->nullable()->after('suspended_at');

            // Plan anterior para las reglas de downgrade.
            $table->uuid('previous_plan_id')->nullable()->after('cancelled_at');
            $table->timestamp('plan_change_effective_at')->nullable()->after('previous_plan_id');

            $table->foreign('previous_plan_id')->references('plan_id')->on('plans')->nullOnDelete();
        });

        // Estados del negocio como entidad.
        Schema::table('businesses', function (Blueprint $table) {
            // Si la columna status ya existe como string, la dejamos y la
            // usamos con los nuevos valores por convención. Si no existe,
            // la creamos.
            if (! Schema::hasColumn('businesses', 'entity_status')) {
                $table->string('entity_status', 30)->default('approved')->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_subscriptions', function (Blueprint $table) {
            $table->dropForeign(['previous_plan_id']);
            $table->dropColumn([
                'status', 'retry_count', 'grace_ends_at', 'suspended_at',
                'cancelled_at', 'previous_plan_id', 'plan_change_effective_at',
            ]);
        });

        Schema::table('businesses', function (Blueprint $table) {
            if (Schema::hasColumn('businesses', 'entity_status')) {
                $table->dropColumn('entity_status');
            }
        });
    }
};
