<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public.mobile_upload_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('session_id', 64)->unique();
            $table->uuid('user_uuid')->nullable()->index();
            $table->string('status', 30)->default('pending')->index();
            $table->string('accept', 500);
            $table->boolean('multiple')->default(true);
            $table->unsignedInteger('max_file_size_mb')->default(10);
            $table->timestamp('expires_at')->index();
            $table->jsonb('context')->nullable();
            $table->timestamps();

            $table->foreign('user_uuid')
                ->references('uuid')
                ->on('auth.usuario')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public.mobile_upload_sessions');
    }
};
