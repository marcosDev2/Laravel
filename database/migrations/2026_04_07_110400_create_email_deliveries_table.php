<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email.deliveries')) {
            return;
        }

        Schema::create('email.deliveries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->foreignId('campaign_id')
                ->constrained('email.campaigns')
                ->cascadeOnDelete();
            $table->foreignId('recipient_id')
                ->nullable()
                ->constrained('email.recipients')
                ->nullOnDelete();
            $table->foreignId('campaign_recipient_id')
                ->constrained('email.campaign_recipients')
                ->cascadeOnDelete();
            $table->uuid('correlation_id');
            $table->string('provider', 80)->nullable();
            $table->string('transport', 80)->nullable();
            $table->string('domain', 190);
            $table->string('status', 50);
            $table->text('smtp_response')->nullable();
            $table->string('message_id', 255)->nullable();
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->string('error_type', 80)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['campaign_recipient_id', 'attempt_number'],
                'email_deliveries_campaign_recipient_attempt_unique'
            );
            $table->index('correlation_id', 'email_deliveries_correlation_idx');
            $table->index('domain', 'email_deliveries_domain_idx');
            $table->index('status', 'email_deliveries_status_idx');
            $table->index('message_id', 'email_deliveries_message_id_idx');
            $table->index('error_type', 'email_deliveries_error_type_idx');
            $table->index('occurred_at', 'email_deliveries_occurred_at_idx');
            $table->index(['campaign_id', 'status'], 'email_deliveries_campaign_status_idx');
            $table->index(['domain', 'status'], 'email_deliveries_domain_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email.deliveries');
    }
};
