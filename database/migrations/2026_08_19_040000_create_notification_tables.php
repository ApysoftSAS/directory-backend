<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->uuid('notification_template_id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('purpose', 60);
            $table->string('subject')->nullable();
            $table->text('body_push');
            $table->text('body_email')->nullable();
            $table->json('variables')->nullable();
            $table->boolean('active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();
            $table->index('purpose');
        });

        Schema::create('notification_campaigns', function (Blueprint $table) {
            $table->uuid('notification_campaign_id')->primary();
            $table->uuid('business_id');
            $table->uuid('coupon_id')->nullable();
            $table->uuid('notification_template_id')->nullable();
            $table->string('title');
            $table->enum('type', ['promotional', 'transactional'])->default('promotional');
            $table->enum('trigger', ['immediate', 'scheduled'])->default('immediate');
            $table->timestamp('scheduled_at')->nullable();
            $table->json('segmentation')->nullable();
            $table->json('channels')->nullable();
            $table->enum('status', ['draft', 'queued', 'sending', 'sent', 'cancelled'])->default('draft');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('opened_count')->default(0);
            $table->unsignedInteger('clicked_count')->default(0);
            $table->unsignedInteger('redeemed_from_campaign')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();
            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();
            $table->foreign('coupon_id')->references('coupon_id')->on('coupons')->nullOnDelete();
            $table->foreign('notification_template_id')->references('notification_template_id')->on('notification_templates')->nullOnDelete();
            $table->foreign('created_by')->references('user_id')->on('users')->nullOnDelete();
            $table->index(['business_id', 'status']);
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->uuid('notification_delivery_id')->primary();
            $table->uuid('notification_campaign_id');
            $table->uuid('app_user_id');
            $table->enum('channel', ['app_push', 'web_push', 'email']);
            $table->enum('status', ['pending', 'sent', 'delivered', 'failed', 'skipped'])->default('pending');
            $table->string('skip_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->uuid('attributed_claim_id')->nullable();
            $table->timestamps();
            $table->foreign('notification_campaign_id')->references('notification_campaign_id')->on('notification_campaigns')->cascadeOnDelete();
            $table->foreign('app_user_id')->references('app_user_id')->on('app_users')->cascadeOnDelete();
            $table->foreign('attributed_claim_id')->references('coupon_claim_id')->on('coupon_claims')->nullOnDelete();
            $table->index(['notification_campaign_id', 'status']);
            $table->index(['app_user_id', 'channel', 'sent_at']);
            $table->unique(['notification_campaign_id', 'app_user_id', 'channel']);
        });

        Schema::create('notification_quotas', function (Blueprint $table) {
            $table->uuid('notification_quota_id')->primary();
            $table->uuid('business_id');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('used')->default(0);
            $table->timestamps();
            $table->foreign('business_id')->references('business_id')->on('businesses')->cascadeOnDelete();
            $table->unique(['business_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_quotas');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_campaigns');
        Schema::dropIfExists('notification_templates');
    }
};
