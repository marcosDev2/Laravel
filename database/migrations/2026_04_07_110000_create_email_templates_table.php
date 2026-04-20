<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS email');

        if (Schema::hasTable('email.templates')) {
            return;
        }

        Schema::create('email.templates', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('correlation_id')->unique()->default(DB::raw('gen_random_uuid()'));
            $table->string('name', 160);
            $table->string('slug', 160)->unique();
            $table->string('subject', 255);
            $table->longText('html_body')->nullable();
            $table->longText('text_body')->nullable();
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->index('is_active', 'email_templates_is_active_idx');
            $table->index('created_by', 'email_templates_created_by_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email.templates');
    }
};
