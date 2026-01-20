<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection('pgsql_audit')->dropIfExists('system_logs');
        Schema::connection('pgsql_audit')->create('system_logs', function (Blueprint $table) {
            $table->id();

            $table->string('model')->index();
            $table->string('table_name')->index();
            $table->uuid('row_uuid')->nullable()->index();

            $table->string('operation', 20);

            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name')->nullable();

            $table->string('route')->nullable();
            $table->string('route_name')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->jsonb('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('pgsql_audit')->dropIfExists('system_logs');
    }
};
