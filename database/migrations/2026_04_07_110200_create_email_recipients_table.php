<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email.recipients')) {
            return;
        }

        Schema::create('email.recipients', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('correlation_id')->default(DB::raw('gen_random_uuid()'));
            $table->string('email', 255);
            $table->string('normalized_email', 255);
            $table->string('domain', 190);
            $table->string('name', 160)->nullable();
            $table->string('source', 100)->nullable();
            $table->string('contact_origin', 160)->nullable();
            $table->json('metadata_json')->nullable();
            $table->boolean('is_unsubscribed')->default(false);
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();

            $table->unique('normalized_email', 'email_recipients_normalized_email_unique');
            $table->index('correlation_id', 'email_recipients_correlation_idx');
            $table->index('domain', 'email_recipients_domain_idx');
            $table->index('source', 'email_recipients_source_idx');
            $table->index('is_unsubscribed', 'email_recipients_is_unsubscribed_idx');
            $table->index(['domain', 'is_unsubscribed'], 'email_recipients_domain_unsubscribed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email.recipients');
    }
};
