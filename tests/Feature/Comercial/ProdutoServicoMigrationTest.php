<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProdutoServicoMigrationTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 100;

    public function test_migration_backfills_comercial_produto_servicos_from_faturamento_table(): void
    {
        $empresa = $this->createEmpresa();
        $legacyUuid = (string) Str::uuid();
        $createdAt = now()->subDay();
        $updatedAt = now();

        DB::statement('DROP TABLE IF EXISTS comercial.produto_servicos CASCADE');
        DB::statement('DROP TABLE IF EXISTS comercial.categoria_produto_servicos CASCADE');

        DB::table('faturamento.produto_servicos')->insert([
            'uuid' => $legacyUuid,
            'nome' => 'CIOT',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
        ]);

        $createMigration = require base_path('database/migrations/2026_03_16_110000_create_comercial_produto_servicos_table.php');
        $createMigration->up();

        $codigoMigration = require base_path('database/migrations/2026_03_30_090000_add_codigo_to_comercial_produto_servicos_table.php');
        $codigoMigration->up();

        $categoriaMigration = require base_path(
            'database/migrations/2026_04_07_130000_create_comercial_categoria_produto_servicos_table.php'
        );
        $categoriaMigration->up();

        $categoriaUuidMigration = require base_path(
            'database/migrations/2026_04_07_131000_add_categoria_produto_servicos_uuid_to_comercial_produto_servicos_table.php'
        );
        $categoriaUuidMigration->up();

        $dropEmpresaUuidMigration = require base_path(
            'database/migrations/2026_04_07_170000_drop_empresa_uuid_from_comercial_produto_servicos_table.php'
        );
        $dropEmpresaUuidMigration->up();

        $this->assertDatabaseHas('comercial.produto_servicos', [
            'uuid' => $legacyUuid,
            'nome' => 'CIOT',
            'codigo' => 'CIOT',
            'ativo' => true,
            'categoria_produto_servicos_uuid' => null,
        ]);

        $this->assertFalse(Schema::hasColumn('comercial.produto_servicos', 'empresa_uuid'));
    }

    public function test_migration_creates_categoria_produto_servicos_table_and_removes_empresa_uuid_column(): void
    {
        $this->assertTrue(Schema::hasTable('comercial.categoria_produto_servicos'));
        $this->assertTrue(
            Schema::hasColumn('comercial.categoria_produto_servicos', 'nome')
        );
        $this->assertTrue(
            Schema::hasColumn('comercial.categoria_produto_servicos', 'ativo')
        );
        $this->assertTrue(
            Schema::hasColumn('comercial.produto_servicos', 'categoria_produto_servicos_uuid')
        );
        $this->assertFalse(
            Schema::hasColumn('comercial.produto_servicos', 'empresa_uuid')
        );
    }

    private function createEmpresa(): array
    {
        self::$sequence++;

        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $documento = str_pad((string) (10000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $documento,
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA MIGRACAO '.self::$sequence,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'pessoa_uuid' => $pessoaUuid,
            'uuid' => $empresaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
        ];
    }
}
