<?php

namespace Tests\Feature\Faturamento;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FaturamentoResponsePatternTest extends TestCase
{
    use RefreshDatabase;

    public function test_motivos_reprovacao_index_returns_paginated_response_pattern(): void
    {
        $now = now();

        DB::table('faturamento.motivo_reprovacao')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'descricao' => 'DOCUMENTO ILEGIVEL',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'descricao' => 'DIVERGENCIA DE VALORES',
                'ativo' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/faturamento/tabela-de-apoio/motivos-reprovacao');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data');
    }

    public function test_tipos_documento_index_returns_paginated_response_pattern(): void
    {
        $now = now();

        DB::table('faturamento.tipo_documento')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'SALDO',
                'sigla' => 'SD',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ADIANTAMENTO',
                'sigla' => 'AD',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/faturamento/tabela-de-apoio/tipos-documento');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonCount(2, 'data');
    }
}
