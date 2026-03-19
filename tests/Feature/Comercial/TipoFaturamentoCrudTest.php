<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TipoFaturamentoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $firstUuid = $this->insertTipoFaturamento([
            'nome' => 'ALFA',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $this->insertTipoFaturamento([
            'nome' => 'QUINZENAL',
            'origem' => 'CONSUMO',
            'ativo' => false,
            'dias' => [
                ['dia' => 4, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/tipos-faturamento');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.uuid', $firstUuid)
            ->assertJsonPath('data.0.dias.0.dia', 2)
            ->assertJsonPath('data.0.dias.0.execucao_dias.0', 1);
    }

    public function test_index_filters_by_nome_origem_and_ativo(): void
    {
        $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'origem' => 'CONSUMO',
            'ativo' => false,
            'dias' => [
                ['dia' => 5, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/tipos-faturamento?nome=semanal&origem=emissao&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'SEMANAL')
            ->assertJsonPath('data.0.origem', 'EMISSAO')
            ->assertJsonPath('data.0.ativo', true);
    }

    public function test_show_returns_tipo_faturamento_with_nested_days(): void
    {
        $uuid = $this->insertTipoFaturamento([
            'nome' => 'FECHAMENTO',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 1, 'execucao_dias' => [1, 2]],
                ['dia' => 4, 'execucao_dias' => [3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->getJson("/api/comercial/tabela-de-apoio/tipos-faturamento/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'FECHAMENTO')
            ->assertJsonPath('data.dias.0.dia', 1)
            ->assertJsonPath('data.dias.1.execucao_dias.4', 7);
    }

    public function test_show_returns_404_for_nonexistent_tipo_faturamento(): void
    {
        $response = $this->getJson('/api/comercial/tabela-de-apoio/tipos-faturamento/' . Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_tipo_faturamento_with_implicit_ativo_true(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => '  Semanal  ',
            'origem' => 'emissao',
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'SEMANAL')
            ->assertJsonPath('data.origem', 'EMISSAO')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.dias.0.dia', 2)
            ->assertJsonPath('data.dias.1.execucao_dias.3', 7);

        $tipoUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.tipo_faturamento', [
            'uuid' => $tipoUuid,
            'nome' => 'SEMANAL',
            'origem' => 'EMISSAO',
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento_dias', [
            'tipo_faturamento_uuid' => $tipoUuid,
            'dias' => 2,
        ]);
    }

    public function test_store_allows_same_nome_with_different_origem(): void
    {
        $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'SEMANAL',
            'origem' => 'CONSUMO',
            'dias' => [
                ['dia' => 5, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'SEMANAL')
            ->assertJsonPath('data.origem', 'CONSUMO');
    }

    public function test_store_returns_422_for_invalid_origem(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'INVALIDO',
            'origem' => 'OUTRO',
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['origem']);
    }

    public function test_store_returns_422_for_duplicate_nome_in_same_origem(): void
    {
        $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'semanal',
            'origem' => 'EMISSAO',
            'dias' => [
                ['dia' => 5, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um tipo de faturamento com este nome para esta origem.');
    }

    public function test_store_returns_422_for_duplicate_dia_in_same_tipo(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'DUPLICADO',
            'origem' => 'EMISSAO',
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 2, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias.1.dia']);
    }

    public function test_store_returns_422_for_day_out_of_range(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'FORA FAIXA',
            'origem' => 'EMISSAO',
            'dias' => [
                ['dia' => 8, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias.0.dia']);
    }

    public function test_store_returns_422_when_execucao_dias_do_not_cover_week(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'SEM COBERTURA',
            'origem' => 'EMISSAO',
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias']);
    }

    public function test_store_returns_422_when_execucao_dias_repeat_across_parents(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/tipos-faturamento', [
            'nome' => 'SOBREPOSICAO',
            'origem' => 'EMISSAO',
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias.1.execucao_dias']);
    }

    public function test_update_replaces_nested_structure(): void
    {
        $uuid = $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response = $this->putJson("/api/comercial/tabela-de-apoio/tipos-faturamento/{$uuid}", [
            'nome' => '  Quinzenal  ',
            'origem' => 'consumo',
            'ativo' => false,
            'dias' => [
                ['dia' => 4, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'QUINZENAL')
            ->assertJsonPath('data.origem', 'CONSUMO')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonCount(1, 'data.dias')
            ->assertJsonPath('data.dias.0.dia', 4)
            ->assertJsonPath('data.dias.0.execucao_dias.6', 7);

        $this->assertDatabaseHas('comercial.tipo_faturamento', [
            'uuid' => $uuid,
            'nome' => 'QUINZENAL',
            'origem' => 'CONSUMO',
            'ativo' => false,
        ]);

        $this->assertDatabaseMissing('comercial.tipo_faturamento_dias', [
            'tipo_faturamento_uuid' => $uuid,
            'dias' => 2,
        ]);
    }

    public function test_destroy_soft_deletes_tipo_faturamento(): void
    {
        $uuid = $this->insertTipoFaturamento([
            'nome' => 'REMOVER',
            'origem' => 'EMISSAO',
            'ativo' => true,
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->deleteJson("/api/comercial/tabela-de-apoio/tipos-faturamento/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.tipo_faturamento', ['uuid' => $uuid]);
    }

    private function insertTipoFaturamento(array $payload): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.tipo_faturamento')->insert([
            'uuid' => $uuid,
            'nome' => $payload['nome'],
            'origem' => $payload['origem'],
            'ativo' => $payload['ativo'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($payload['dias'] as $diaPayload) {
            $diaUuid = (string) Str::uuid();

            DB::table('comercial.tipo_faturamento_dias')->insert([
                'uuid' => $diaUuid,
                'tipo_faturamento_uuid' => $uuid,
                'dias' => $diaPayload['dia'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($diaPayload['execucao_dias'] as $execucaoDia) {
                DB::table('comercial.tipo_faturamento_execucao_dias')->insert([
                    'uuid' => (string) Str::uuid(),
                    'tipo_faturamento_dia_uuid' => $diaUuid,
                    'dias' => $execucaoDia,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return $uuid;
    }
}
