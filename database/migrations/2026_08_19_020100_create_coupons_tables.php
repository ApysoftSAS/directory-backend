<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Motor de bonos: el nucleo del producto.
 *
 * Tres tablas:
 *   coupons        - el bono que publica el negocio
 *   coupon_branches- sedes donde aplica
 *   coupon_claims  - el cupon individual que reclama cada usuario
 *
 * La distincion entre bono y cupon es la pieza clave. El bono es la oferta;
 * el cupon es el derecho concreto de una persona a esa oferta. Sin esa
 * separacion no se puede saber quien reclamo que, ni impedir que un mismo
 * codigo se canjee veinte veces.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('coupon_id')->primary();
            $table->uuid('business_id');

            // flash: proximidad, temporizador y stock
            // welcome: primer uso, una vez por usuario verificado
            // discount: descuento con vigencia y limites
            $table->enum('type', ['flash', 'welcome', 'discount']);

            $table->string('title');
            $table->text('description')->nullable();
            $table->text('terms')->nullable();

            // percentage: 20 => 20%
            // fixed_amount: 5000 => $5.000
            // custom: la oferta se describe en el titulo (2x1, producto gratis)
            $table->enum('discount_type', ['percentage', 'fixed_amount', 'custom']);
            $table->decimal('discount_value', 12, 2)->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            // Franjas horarias: [{"days":[1,2,3],"from":"12:00","to":"15:00"}]
            $table->json('time_windows')->nullable();

            // null = sin limite de existencias
            $table->unsignedInteger('total_stock')->nullable();

            // Contadores desnormalizados. Se actualizan de forma atomica al
            // reclamar y al canjear: contar filas de coupon_claims en cada
            // peticion no aguanta la concurrencia de una promocion flash.
            $table->unsignedInteger('claimed_count')->default(0);
            $table->unsignedInteger('redeemed_count')->default(0);

            $table->unsignedSmallInteger('max_per_user')->default(1);

            // Vigencia del cupon una vez reclamado, en horas. null = hasta que
            // termine el bono.
            $table->unsignedSmallInteger('claim_validity_hours')->nullable();

            $table->boolean('is_cumulative')->default(false);

            // Solo para flash
            $table->unsignedTinyInteger('proximity_radius_km')->nullable();
            $table->unsignedSmallInteger('flash_duration_minutes')->nullable();

            // Restriccion geografica opcional
            $table->uuid('city_id')->nullable();
            $table->boolean('applies_to_all_branches')->default(true);

            $table->enum('status', [
                'draft', 'scheduled', 'active', 'paused',
                'exhausted', 'expired', 'cancelled',
            ])->default('draft');

            $table->timestamp('published_at')->nullable();
            $table->timestamp('exhausted_at')->nullable();

            $table->uuid('created_by')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();
            $table->foreign('city_id')->references('city_id')->on('cities')->nullOnDelete();
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();

            // El feed publico filtra por estado y vigencia; el dashboard del
            // negocio filtra por negocio y estado.
            $table->index(['status', 'ends_at']);
            $table->index(['business_id', 'status']);
            $table->index(['city_id', 'status']);
            $table->index('published_at');
        });

        Schema::create('coupon_branches', function (Blueprint $table) {
            $table->uuid('coupon_branch_id')->primary();
            $table->uuid('coupon_id');
            $table->uuid('business_branches_id');
            $table->timestamps();

            $table->foreign('coupon_id')->references('coupon_id')->on('coupons')->cascadeOnDelete();
            $table->foreign('business_branches_id')
                ->references('business_branches_id')
                ->on('business_branches')
                ->cascadeOnDelete();

            $table->unique(['coupon_id', 'business_branches_id']);
        });

        Schema::create('coupon_claims', function (Blueprint $table) {
            $table->uuid('coupon_claim_id')->primary();
            $table->uuid('coupon_id');
            $table->uuid('app_user_id');

            // Codigo visible que el usuario presenta en el punto de venta.
            // En la Fase 3 se acompana de un QR dinamico firmado; este codigo
            // queda como respaldo cuando no hay conexion en la caja.
            $table->string('code', 12)->unique();

            $table->enum('status', [
                'claimed', 'redeemed', 'expired', 'returned', 'cancelled',
            ])->default('claimed');

            $table->timestamp('claimed_at');
            $table->timestamp('expires_at');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // Se llenan en la Fase 3, cuando exista el rol validador.
            $table->uuid('redeemed_branch_id')->nullable();
            $table->uuid('redeemed_by')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->foreign('coupon_id')->references('coupon_id')->on('coupons')->cascadeOnDelete();
            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->foreign('redeemed_branch_id')
                ->references('business_branches_id')
                ->on('business_branches')
                ->nullOnDelete();

            $table->index(['app_user_id', 'status']);
            $table->index(['coupon_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_claims');
        Schema::dropIfExists('coupon_branches');
        Schema::dropIfExists('coupons');
    }
};
