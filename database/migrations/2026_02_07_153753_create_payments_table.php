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
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('payment_id')->primary();
            $table->string('reference')->unique();
            $table->string('wompi_transaction_id')->nullable();
            $table->enum('status', [
                'PENDING',
                'APPROVED',
                'DECLINED',
                'VOIDED',
                'ERROR',
                'EXPIRED',
            ])->default('PENDING');
            
            // Montos
            $table->integer('subtotal_in_cents');// El monto original sin descuentos ni impuestos
            $table->integer('discount_in_cents')->default(0);// Para guardar el monto total de descuentos aplicados, aunque también guardamos detalles del descuento
            $table->integer('tax_in_cents')->default(0);// Si aplicamos impuestos, aunque Wompi no los maneje directamente, es útil para auditoría
            $table->integer('total_in_cents');// El monto final que se le cobra al cliente, después de aplicar descuentos e impuestos
            
            // Descuento
            $table->integer('discount_value')->nullable();// Si es porcentaje, guardamos el valor numérico (ej. 10 para 10%).

            // Fees y conciliación
            $table->integer('payment_gateway_fee_in_cents')->nullable();// Lo que cobra Wompi por la transacción
            $table->integer('net_received_in_cents')->nullable();// Lo que realmente recibimos después de fees y descuentos

            // Contexto
            $table->string('currency', 3)->default('COP');// ISO 4217
            $table->string('plan_id')->nullable();// Para referencia, aunque también guardamos un snapshot del plan
            $table->json('plan_snapshot')->nullable();// Para almacenar una copia de los detalles del plan al momento del pago (precio, características, etc.)
            $table->integer('number_of_months')->nullable();// Para saber cuántos meses se están pagando (útil para descuentos por cantidad de meses)
            $table->string('customer_email')->nullable();// Correo

            // Auditoría
            $table->json('raw_response')->nullable();// Para almacenar la respuesta completa de Wompi
            $table->timestamp('finalized_at')->nullable();// Para saber cuándo se finalizó el pago (aprobado, rechazado, etc.)
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
