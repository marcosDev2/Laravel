<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function auditConnection(): string
    {
        return (string) config('database.audit_connection', 'pgsql_audit');
    }

    private function auditSchema(string $connection): string
    {
        $schema = config("database.connections.{$connection}.schema");
        if (is_string($schema) && trim($schema) !== '') {
            return trim(explode(',', $schema)[0]);
        }

        $searchPath = config("database.connections.{$connection}.search_path");
        if (is_string($searchPath) && trim($searchPath) !== '') {
            return trim(explode(',', $searchPath)[0], " \t\n\r\0\x0B\"");
        }

        return 'public';
    }

    private function currentUserIdType(string $connection): ?string
    {
        return DB::connection($connection)
            ->table('information_schema.columns')
            ->where('table_schema', $this->auditSchema($connection))
            ->where('table_name', 'system_logs')
            ->where('column_name', 'user_id')
            ->value('data_type');
    }

    public function up(): void
    {
        $connection = $this->auditConnection();
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('system_logs')) {
            $schema->create('system_logs', function (Blueprint $table) {
                $table->id();
                $table->string('model')->index();
                $table->string('table_name')->index();
                $table->uuid('row_uuid')->nullable()->index();
                $table->string('operation', 20);
                $table->uuid('user_id')->nullable()->index();
                $table->string('user_name')->nullable();
                $table->string('route')->nullable();
                $table->string('route_name')->nullable();
                $table->string('ip', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->jsonb('old_values')->nullable();
                $table->jsonb('new_values')->nullable();
                $table->timestamps();
            });

            return;
        }

        if ($this->currentUserIdType($connection) !== 'uuid') {
            DB::connection($connection)->statement(
                'ALTER TABLE system_logs ALTER COLUMN user_id TYPE uuid USING NULL::uuid'
            );
        }
    }

    public function down(): void
    {
        Schema::connection($this->auditConnection())->dropIfExists('system_logs');
    }
};
