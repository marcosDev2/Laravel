<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const DEFAULT_NIVEL_ACESSO = 1;

    private const NIVEIS_POR_GRUPO = [
        'ADMIN' => 3,
        'DIRETORIA' => 2,
        'FINANCEIRO' => 2,
        'FISCAL' => 2,
        'COMERCIAL' => 2,
        'RH' => 1,
        'OPERACIONAL' => 1,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('autorizacao.permissao_grupo')) {
            return;
        }

        if (! Schema::hasColumn('autorizacao.permissao_grupo', 'nivel_acesso')) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table): void {
                $table->integer('nivel_acesso')
                    ->default(self::DEFAULT_NIVEL_ACESSO)
                    ->after('tipo_pessoa_permitido_uuid');
            });
        }

        DB::table('autorizacao.permissao_grupo')
            ->whereNull('nivel_acesso')
            ->update([
                'nivel_acesso' => self::DEFAULT_NIVEL_ACESSO,
            ]);

        foreach (self::NIVEIS_POR_GRUPO as $grupoNome => $nivelAcesso) {
            DB::table('autorizacao.permissao_grupo')
                ->whereRaw('upper(grupo_nome) = ?', [mb_strtoupper($grupoNome)])
                ->update([
                    'nivel_acesso' => $nivelAcesso,
                ]);
        }

        DB::table('autorizacao.permissao_grupo')
            ->where('nivel_acesso', '>', 3)
            ->update([
                'nivel_acesso' => 3,
            ]);

        $indexName = 'aut_permissao_grupo_nivel_acesso_idx';

        $indexExists = DB::table('pg_indexes')
            ->where('schemaname', 'autorizacao')
            ->where('tablename', 'permissao_grupo')
            ->where('indexname', $indexName)
            ->exists();

        if (! $indexExists) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table) use ($indexName): void {
                $table->index('nivel_acesso', $indexName);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('autorizacao.permissao_grupo')) {
            return;
        }

        $indexName = 'aut_permissao_grupo_nivel_acesso_idx';

        $indexExists = DB::table('pg_indexes')
            ->where('schemaname', 'autorizacao')
            ->where('tablename', 'permissao_grupo')
            ->where('indexname', $indexName)
            ->exists();

        if ($indexExists) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table) use ($indexName): void {
                $table->dropIndex($indexName);
            });
        }

        if (Schema::hasColumn('autorizacao.permissao_grupo', 'nivel_acesso')) {
            Schema::table('autorizacao.permissao_grupo', function (Blueprint $table): void {
                $table->dropColumn('nivel_acesso');
            });
        }
    }
};
