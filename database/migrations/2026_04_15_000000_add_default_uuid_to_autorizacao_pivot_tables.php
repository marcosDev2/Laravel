<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->tables() as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid SET DEFAULT gen_random_uuid()");
        }
    }

    public function down(): void
    {
        foreach ($this->tables() as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN uuid DROP DEFAULT");
        }
    }

    private function tables(): array
    {
        return [
            'autorizacao.usuario_permissao_grupo',
            'autorizacao.permissao_grupo_permissao',
            'autorizacao.usuario_permissao_negada',
            'autorizacao.usuario_empresarial_grupo',
            'autorizacao.permissao_grupo_permissao_design',
            'autorizacao.usuario_permissao_design_negada',
        ];
    }
};
