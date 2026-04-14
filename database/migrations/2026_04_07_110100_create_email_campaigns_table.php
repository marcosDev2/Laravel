<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email.campaigns')) {
            return;
        }

        Schema::create('email.campaigns', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('correlation_id')->unique();
            $table->string('name', 160);
            $table->string('type', 50);
            $table->string('status', 50);
            $table->string('subject', 255);
            $table->string('from_name', 160)->nullable();
            $table->string('from_email', 255);
            $table->string('reply_to_email', 255)->nullable();
            $table->foreignId('template_id')
                ->nullable()
                ->constrained('email.templates')
                ->nullOnDelete();
            $table->longText('html_body_snapshot')->nullable();
            $table->longText('text_body_snapshot')->nullable();
            $table->unsignedInteger('max_recipients_limit')->nullable();
            $table->boolean('requires_confirmation')->default(false);
            $table->boolean('is_dry_run')->default(false);
            $table->unsignedInteger('max_concurrency')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->index('type', 'email_campaigns_type_idx');
            $table->index('status', 'email_campaigns_status_idx');
            $table->index('scheduled_at', 'email_campaigns_scheduled_at_idx');
            $table->index('created_by', 'email_campaigns_created_by_idx');
            $table->index(['type', 'status'], 'email_campaigns_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email.campaigns');
    }
};
