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
        Schema::create('subscription_activation_logs', function (Blueprint $table) {
            $table->uuid('log_id')->primary();

            $table->string('subscription_id');
            $table->uuid('business_id');
            $table->string('plan_id');

            $table->enum('reason_code', [
                'MANUAL_PAYMENT_VERIFIED',
                'PAYMENT_GATEWAY_ERROR',
                'ADMIN_COURTESY',
            ]);

            $table->text('observation')->nullable();
            $table->string('transaction_id')->nullable();
            $table->text('proof_url')->nullable();

            $table->uuid('payment_id')->nullable();
            $table->uuid('activated_by_admin_id');

            $table->timestamp('activated_at')->useCurrent();
            $table->timestamps();

            $table->foreign('subscription_id')
                ->references('subscription_id')
                ->on('business_subscriptions')
                ->cascadeOnDelete();

            $table->foreign('plan_id')
                ->references('plan_id')
                ->on('plans');

            $table->foreign('payment_id')
                ->references('payment_id')
                ->on('payments')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_activation_logs');
    }
};
