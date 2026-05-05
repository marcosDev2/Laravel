<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public.mobile_upload_files', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('mobile_upload_session_id')->index();
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->string('path');
            $table->string('disk')->nullable()->default('local');
            $table->unsignedBigInteger('last_modified')->nullable();
            $table->timestamps();

            $table->foreign('mobile_upload_session_id')
                ->references('id')
                ->on('public.mobile_upload_sessions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public.mobile_upload_files');
    }
};
