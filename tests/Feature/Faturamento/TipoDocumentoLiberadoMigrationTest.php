<?php

namespace Tests\Feature\Faturamento;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class TipoDocumentoLiberadoMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_tipo_documento_liberado_table_and_liberado_column(): void
    {
        $this->assertTrue(Schema::hasTable('faturamento.tipo_documento_liberado'));
        $this->assertTrue(Schema::hasColumns('faturamento.tipo_documento_liberado', [
            'uuid',
            'tipo_documento_uuid',
            'created_at',
            'updated_at',
        ]));
        $this->assertTrue(Schema::hasColumn('lancamento.lancamento_item', 'liberado'));
    }

    public function test_tipo_documento_uuid_is_unique_in_tipo_documento_liberado_table(): void
    {
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        DB::table('faturamento.tipo_documento_liberado')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('faturamento.tipo_documento_liberado')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }
}
