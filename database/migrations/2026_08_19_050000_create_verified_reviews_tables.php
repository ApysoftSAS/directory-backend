<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reseñas verificadas y encuestas.
 *
 * La tabla existente `verified_review_businesses` guarda user_name y user_email
 * como texto suelto, sin relacion con una cuenta ni con un canje. Con esa
 * estructura no se puede garantizar que solo califique quien canjeo.
 *
 * Se crea una tabla nueva `verified_reviews` con relaciones reales a
 * `app_users` y `coupon_claims`. La tabla anterior se conserva pero deja de
 * usarse para las nuevas reseñas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verified_reviews', function (Blueprint $table) {
            $table->uuid('verified_review_id')->primary();
            $table->uuid('business_id');
            $table->uuid('app_user_id');
            $table->uuid('coupon_claim_id');

            $table->unsignedTinyInteger('rating'); // 1–5
            $table->text('comment')->nullable();

            // Respuesta publica del negocio. Solo una por resena.
            $table->text('business_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->uuid('replied_by')->nullable();

            // Moderacion
            $table->boolean('visible')->default(true);
            $table->boolean('reported')->default(false);
            $table->text('report_reason')->nullable();
            $table->uuid('moderated_by')->nullable();
            $table->text('moderation_notes')->nullable();
            $table->timestamp('moderated_at')->nullable();

            $table->timestamps();

            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();
            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->foreign('coupon_claim_id')->references('coupon_claim_id')->on('coupon_claims')->cascadeOnDelete();
            $table->foreign('replied_by')->references('user_id')->on('users')->nullOnDelete();
            $table->foreign('moderated_by')->references('user_id')->on('users')->nullOnDelete();

            // Un usuario solo puede dejar una resena por canje.
            $table->unique('coupon_claim_id');
            $table->index(['business_id', 'visible', 'created_at']);
            $table->index('app_user_id');
        });

        // Encuestas: se envian automaticamente tras el canje.
        Schema::create('satisfaction_surveys', function (Blueprint $table) {
            $table->uuid('satisfaction_survey_id')->primary();
            $table->uuid('coupon_claim_id');
            $table->uuid('app_user_id');
            $table->uuid('business_id');

            $table->enum('status', ['pending', 'sent', 'answered', 'expired'])->default('pending');

            $table->unsignedTinyInteger('score')->nullable(); // 1–5
            $table->text('feedback')->nullable();

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('expires_at');

            $table->timestamps();

            $table->foreign('coupon_claim_id')->references('coupon_claim_id')->on('coupon_claims')->cascadeOnDelete();
            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();

            $table->unique('coupon_claim_id');
            $table->index(['status', 'expires_at']);
        });

        // Cache de calificacion promedio. Se recalcula al publicar o moderar
        // una resena, no en cada consulta del directorio.
        Schema::create('business_ratings', function (Blueprint $table) {
            $table->uuid('business_rating_id')->primary();
            $table->uuid('business_id')->unique();
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->timestamps();

            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_ratings');
        Schema::dropIfExists('satisfaction_surveys');
        Schema::dropIfExists('verified_reviews');
    }
};
