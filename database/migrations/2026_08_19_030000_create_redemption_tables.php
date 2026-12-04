<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Validadores de sucursal y detección de anomalías.
 *
 * branch_validators:
 *   Quien puede validar canjes en una sucursal. Separado de users y de
 *   user_roles a propósito: un validador solo necesita acceso a su sucursal,
 *   y darle las credenciales del dashboard completo del negocio es un riesgo
 *   operativo y de datos. El dueño del negocio crea y revoca validadores desde
 *   su dashboard.
 *
 * redemption_logs:
 *   Registro completo de cada canje: quién, dónde, cuándo, con qué método.
 *   Se guarda siempre, incluso si el canje se revierte después. Es la
 *   evidencia que resuelve disputas entre usuario y negocio.
 *
 * anomaly_alerts:
 *   Patrones sospechosos detectados por el sistema. No bloquea nada de forma
 *   automática: alerta al SuperAdmin y queda a su criterio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_validators', function (Blueprint $table) {
            $table->uuid('branch_validator_id')->primary();
            $table->uuid('business_id');
            $table->uuid('business_branches_id');

            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('pin', 6)->nullable();

            $table->boolean('active')->default(true);

            $table->uuid('created_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();
            $table->foreign('business_branches_id')->references('business_branches_id')->on('business_branches')->cascadeOnDelete();
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();

            $table->index(['business_branches_id', 'active']);
            $table->index('business_id');
        });

        Schema::create('redemption_logs', function (Blueprint $table) {
            $table->uuid('redemption_log_id')->primary();
            $table->uuid('coupon_claim_id');
            $table->uuid('branch_validator_id')->nullable();
            $table->uuid('business_branches_id');

            $table->enum('action', ['redeemed', 'reversed']);

            // 'online' = validación en tiempo real contra el servidor
            // 'deferred' = canje sin conexión, sincronizado después
            $table->enum('method', ['online', 'deferred'])->default('online');

            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();

            $table->text('reason')->nullable();

            $table->string('ip_address', 45)->nullable();

            $table->timestamp('performed_at');
            $table->timestamps();

            $table->foreign('coupon_claim_id')->references('coupon_claim_id')->on('coupon_claims')->cascadeOnDelete();
            $table->foreign('branch_validator_id')->references('branch_validator_id')->on('branch_validators')->nullOnDelete();
            $table->foreign('business_branches_id')->references('business_branches_id')->on('business_branches')->cascadeOnDelete();

            $table->index(['coupon_claim_id', 'action']);
            $table->index(['branch_validator_id', 'performed_at']);
            $table->index('performed_at');
        });

        Schema::create('anomaly_alerts', function (Blueprint $table) {
            $table->uuid('anomaly_alert_id')->primary();

            // rapid_redemptions, off_hours, location_mismatch, bulk_claims
            $table->string('type', 60);

            $table->uuid('business_id')->nullable();
            $table->uuid('branch_validator_id')->nullable();
            $table->uuid('app_user_id')->nullable();

            $table->text('description');
            $table->json('metadata')->nullable();

            $table->boolean('reviewed')->default(false);
            $table->uuid('reviewed_by')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->foreign('business_id')->references('business_id')->on('businesses')->nullOnDelete();
            $table->foreign('branch_validator_id')->references('branch_validator_id')->on('branch_validators')->nullOnDelete();
            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->nullOnDelete();
            $table->foreign('reviewed_by')->references('user_id')->on('users')->nullOnDelete();

            $table->index(['reviewed', 'created_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anomaly_alerts');
        Schema::dropIfExists('redemption_logs');
        Schema::dropIfExists('branch_validators');
    }
};
