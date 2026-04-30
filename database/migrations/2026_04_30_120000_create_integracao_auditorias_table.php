<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function auditConnection(): string
    {
        return (string) config('database.audit_connection', 'pgsql_audit');
    }

    public function up(): void
    {
        $schema = Schema::connection($this->auditConnection());

        if ($schema->hasTable('integracao_auditorias')) {
            return;
        }

        $schema->create('integracao_auditorias', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('produto_codigo', 60)->nullable()->index();
            $table->string('ability', 120)->nullable();
            $table->string('http_method', 12)->nullable();
            $table->string('route')->nullable()->index();
            $table->string('route_name')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('auth_mode', 40)->nullable();
            $table->text('bearer_token')->nullable();
            $table->uuid('integracao_token_uuid')->nullable()->index();
            $table->uuid('user_uuid')->nullable();
            $table->uuid('lancamento_uuid')->nullable()->index();
            $table->jsonb('query_params_json')->nullable();
            $table->jsonb('request_body_json')->nullable();
            $table->jsonb('integration_request_json')->nullable();
            $table->jsonb('integration_response_json')->nullable();
            $table->jsonb('api_response_json')->nullable();
            $table->string('final_status', 20)->nullable()->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('message')->nullable();
            $table->string('exception_class')->nullable();
            $table->string('protocolo_externo', 120)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->auditConnection())->dropIfExists('integracao_auditorias');
    }
};
