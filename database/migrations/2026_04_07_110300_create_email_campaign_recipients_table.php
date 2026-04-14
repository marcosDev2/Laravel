<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email.campaign_recipients')) {
            return;
        }

        Schema::create('email.campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('campaign_id')
                ->constrained('email.campaigns')
                ->cascadeOnDelete();
            $table->foreignId('recipient_id')
                ->nullable()
                ->constrained('email.recipients')
                ->nullOnDelete();
            $table->uuid('correlation_id');
            $table->string('email', 255);
            $table->string('normalized_email', 255);
            $table->string('domain', 190);
            $table->string('name', 160)->nullable();
            $table->string('status', 50);
            $table->string('suppression_reason', 120)->nullable();
            $table->timestamp('send_after')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->string('message_id', 255)->nullable();
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->string('smtp_code', 20)->nullable();
            $table->string('error_code', 80)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(
                ['campaign_id', 'normalized_email'],
                'email_campaign_recipients_campaign_normalized_email_unique'
            );
            $table->index('correlation_id', 'email_campaign_recipients_correlation_idx');
            $table->index('domain', 'email_campaign_recipients_domain_idx');
            $table->index('status', 'email_campaign_recipients_status_idx');
            $table->index('message_id', 'email_campaign_recipients_message_id_idx');
            $table->index(['campaign_id', 'status'], 'email_campaign_recipients_campaign_status_idx');
            $table->index(['campaign_id', 'domain'], 'email_campaign_recipients_campaign_domain_idx');
            $table->index(['status', 'send_after'], 'email_campaign_recipients_status_send_after_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email.campaign_recipients');
    }
};
