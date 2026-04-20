<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email.suppressions')) {
            return;
        }

        Schema::create('email.suppressions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('correlation_id')->nullable();
            $table->foreignId('campaign_id')
                ->nullable()
                ->constrained('email.campaigns')
                ->nullOnDelete();
            $table->foreignId('recipient_id')
                ->nullable()
                ->constrained('email.recipients')
                ->nullOnDelete();
            $table->string('email', 255);
            $table->string('normalized_email', 255);
            $table->string('domain', 190);
            $table->string('reason', 120);
            $table->string('source', 120)->nullable();
            $table->string('contact_origin', 160)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique('normalized_email', 'email_suppressions_normalized_email_unique');
            $table->index('correlation_id', 'email_suppressions_correlation_idx');
            $table->index('domain', 'email_suppressions_domain_idx');
            $table->index('reason', 'email_suppressions_reason_idx');
            $table->index('source', 'email_suppressions_source_idx');
            $table->index('expires_at', 'email_suppressions_expires_at_idx');
            $table->index(['domain', 'reason'], 'email_suppressions_domain_reason_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email.suppressions');
    }
};
