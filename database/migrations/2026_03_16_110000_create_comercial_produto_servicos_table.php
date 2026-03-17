<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comercial.produto_servicos', function (Blueprint $table) {
            $table->uuid('uuid')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->string('nome', 255);
            $table->boolean('ativo')->default(true);
            $table->uuid('empresa_uuid');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('empresa_uuid')
                ->references('pessoa_uuid')
                ->on('crm.empresa')
                ->restrictOnDelete();

            $table->index('empresa_uuid', 'comercial_prod_serv_empresa_idx');
        });

        if ($this->legacyTableExists()) {
            DB::statement(<<<'SQL'
                INSERT INTO comercial.produto_servicos (
                    uuid,
                    nome,
                    ativo,
                    empresa_uuid,
                    created_at,
                    updated_at,
                    deleted_at
                )
                SELECT
                    fps.uuid,
                    fps.nome,
                    true,
                    emp.pessoa_uuid,
                    fps.created_at,
                    fps.updated_at,
                    null
                FROM faturamento.produto_servicos fps
                INNER JOIN crm.empresa emp
                    ON emp.uuid = fps.empresa_uuid
                ON CONFLICT (uuid) DO NOTHING
            SQL);
        }

        $duplicatedNames = DB::table('comercial.produto_servicos')
            ->selectRaw('lower(nome) as nome_normalizado')
            ->groupByRaw('lower(nome)')
            ->havingRaw('count(*) > 1')
            ->pluck('nome_normalizado')
            ->all();

        if (!empty($duplicatedNames)) {
            throw new RuntimeException(
                'Existem nomes duplicados em comercial.produto_servicos: ' . implode(', ', $duplicatedNames)
            );
        }

        DB::statement(
            'CREATE UNIQUE INDEX comercial_prod_serv_nome_unique_idx
             ON comercial.produto_servicos (lower(nome))
             WHERE deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('comercial.produto_servicos');
    }

    private function legacyTableExists(): bool
    {
        return DB::table('information_schema.tables')
            ->where('table_schema', 'faturamento')
            ->where('table_name', 'produto_servicos')
            ->exists();
    }
};
