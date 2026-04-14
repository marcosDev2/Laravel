<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TipoFaturamentoCrudTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/comercial/tipos-faturamento';

    public function test_index_returns_paginated_list_with_grouped_origens(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('NOTA FISCAL', 'NF');

        $firstUuid = $this->insertTipoFaturamento([
            'nome' => 'ALFA',
            'ativo' => true,
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoA]],
            ],
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $this->insertTipoFaturamento([
            'nome' => 'QUINZENAL',
            'ativo' => false,
            'origem' => [
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoB]],
            ],
            'dias' => [
                ['dia' => 4, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->getJson(self::BASE_URL);

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.uuid', $firstUuid)
            ->assertJsonPath('data.0.origem.0.nome_origem', 'EMISSAO')
            ->assertJsonPath('data.0.origem.0.documentos_uuid.0', $documentoA)
            ->assertJsonPath('data.0.dias.0.dia', 2);
    }

    public function test_index_filters_by_nome_origem_and_ativo(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');

        $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'ativo' => true,
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoA]],
            ],
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $this->insertTipoFaturamento([
            'nome' => 'QUINZENAL',
            'ativo' => false,
            'origem' => [
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoB]],
            ],
            'dias' => [
                ['dia' => 5, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->getJson(self::BASE_URL . '?nome=semanal&origem=emissao&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'SEMANAL')
            ->assertJsonPath('data.0.origem.0.nome_origem', 'EMISSAO')
            ->assertJsonPath('data.0.ativo', true);
    }

    public function test_show_returns_tipo_faturamento_with_nested_days_and_origens(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');
        $documentoC = $this->insertTipoDocumento('RECIBO', 'REC');
        $uuid = $this->insertTipoFaturamento([
            'nome' => 'FECHAMENTO',
            'ativo' => true,
            'origem' => [
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoC]],
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoB, $documentoA]],
            ],
            'dias' => [
                ['dia' => 1, 'execucao_dias' => [1, 2]],
                ['dia' => 4, 'execucao_dias' => [3, 4, 5, 6, 7]],
            ],
        ]);

        $documentosEmissao = collect([$documentoA, $documentoB])->sort()->values()->all();

        $response = $this->getJson(self::BASE_URL . "/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'FECHAMENTO')
            ->assertJsonPath('data.origem.0.nome_origem', 'EMISSAO')
            ->assertJsonPath('data.origem.0.documentos_uuid.0', $documentosEmissao[0])
            ->assertJsonPath('data.origem.0.documentos_uuid.1', $documentosEmissao[1])
            ->assertJsonPath('data.origem.1.nome_origem', 'CONSUMO')
            ->assertJsonPath('data.origem.1.documentos_uuid.0', $documentoC)
            ->assertJsonPath('data.dias.0.dia', 1)
            ->assertJsonPath('data.dias.1.execucao_dias.4', 7);
    }

    public function test_show_returns_404_for_nonexistent_tipo_faturamento(): void
    {
        $response = $this->getJson(self::BASE_URL . '/' . Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_tipo_faturamento_with_implicit_ativo_true_and_one_origem(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => '  Semanal  ',
            'origem' => [
                [
                    'nome_origem' => 'emissao',
                    'documentos_uuid' => [$documentoUuid],
                ],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'SEMANAL')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.origem.0.nome_origem', 'EMISSAO')
            ->assertJsonPath('data.origem.0.documentos_uuid.0', $documentoUuid)
            ->assertJsonPath('data.dias.0.plano_pagamento_uuid', $planoUuid)
            ->assertJsonPath('data.dias.1.execucao_dias.3', 7);

        $tipoUuid = $response->json('data.uuid');

        $this->assertDatabaseHas('comercial.tipo_faturamento', [
            'uuid' => $tipoUuid,
            'nome' => 'SEMANAL',
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento_origem_documento', [
            'tipo_faturamento_uuid' => $tipoUuid,
            'nome_origem' => 'EMISSAO',
            'tipo_documento_uuid' => $documentoUuid,
        ]);

        $this->assertDatabaseHas('comercial.tipo_faturamento_dias', [
            'tipo_faturamento_uuid' => $tipoUuid,
            'dias' => 2,
            'plano_pagamento_uuid' => $planoUuid,
        ]);
    }

    public function test_store_creates_tipo_faturamento_with_two_origens(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');
        $documentoC = $this->insertTipoDocumento('RECIBO', 'REC');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'SEMANAL',
            'ativo' => true,
            'origem' => [
                [
                    'nome_origem' => 'EMISSAO',
                    'documentos_uuid' => [$documentoA],
                ],
                [
                    'nome_origem' => 'CONSUMO',
                    'documentos_uuid' => [$documentoC, $documentoB],
                ],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $documentosConsumo = collect([$documentoB, $documentoC])->sort()->values()->all();

        $response->assertCreated()
            ->assertJsonPath('data.origem.0.nome_origem', 'EMISSAO')
            ->assertJsonPath('data.origem.0.documentos_uuid.0', $documentoA)
            ->assertJsonPath('data.origem.1.nome_origem', 'CONSUMO')
            ->assertJsonPath('data.origem.1.documentos_uuid.0', $documentosConsumo[0])
            ->assertJsonPath('data.origem.1.documentos_uuid.1', $documentosConsumo[1]);
    }

    public function test_store_returns_422_for_invalid_origem(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'INVALIDO',
            'origem' => [
                [
                    'nome_origem' => 'OUTRO',
                    'documentos_uuid' => [$documentoUuid],
                ],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['origem.0.nome_origem']);
    }

    public function test_store_returns_422_for_duplicate_nome(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');
        $planoUuid = $this->insertPlanoPagamento();

        $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'ativo' => true,
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoA]],
            ],
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'semanal',
            'origem' => [
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoB]],
            ],
            'dias' => [
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um tipo de faturamento com este nome.');
    }

    public function test_store_returns_422_for_duplicate_nome_origem_in_same_tipo(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'DUPLICADO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoA]],
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoB]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['origem.1.nome_origem']);
    }

    public function test_store_returns_422_for_duplicate_documento_within_same_origem(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'MESMO DOCUMENTO',
            'origem' => [
                [
                    'nome_origem' => 'EMISSAO',
                    'documentos_uuid' => [$documentoUuid, $documentoUuid],
                ],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['origem.0.documentos_uuid']);
    }

    public function test_store_returns_422_for_duplicate_documento_across_origens(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'CONFLITO DOCUMENTO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['origem.1.documentos_uuid']);
    }

    public function test_store_returns_422_for_third_origem(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');
        $documentoC = $this->insertTipoDocumento('RECIBO', 'REC');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'EXCESSO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoA]],
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoB]],
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoC]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['origem']);
    }

    public function test_store_returns_422_for_duplicate_dia_in_same_tipo(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'DUPLICADO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias.1.dia']);
    }

    public function test_store_returns_422_when_execucao_dias_do_not_cover_week(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoUuid = $this->insertPlanoPagamento();

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'SEM COBERTURA',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [4, 5, 6]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias']);
    }

    public function test_update_replaces_nested_structure(): void
    {
        $documentoA = $this->insertTipoDocumento('SALDO', 'SD');
        $documentoB = $this->insertTipoDocumento('ADIANTAMENTO', 'AD');
        $documentoC = $this->insertTipoDocumento('RECIBO', 'REC');
        $planoUuid = $this->insertPlanoPagamento();

        $uuid = $this->insertTipoFaturamento([
            'nome' => 'SEMANAL',
            'ativo' => true,
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoA]],
            ],
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3]],
                ['dia' => 5, 'execucao_dias' => [4, 5, 6, 7]],
            ],
        ]);

        $response = $this->putJson(self::BASE_URL . "/{$uuid}", [
            'nome' => '  Quinzenal  ',
            'origem' => [
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$documentoC, $documentoB]],
            ],
            'dias' => [
                ['dia' => 4, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $documentosConsumo = collect([$documentoB, $documentoC])->sort()->values()->all();

        $response->assertOk()
            ->assertJsonPath('data.nome', 'QUINZENAL')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonCount(1, 'data.origem')
            ->assertJsonPath('data.origem.0.nome_origem', 'CONSUMO')
            ->assertJsonPath('data.origem.0.documentos_uuid.0', $documentosConsumo[0])
            ->assertJsonPath('data.origem.0.documentos_uuid.1', $documentosConsumo[1])
            ->assertJsonCount(1, 'data.dias')
            ->assertJsonPath('data.dias.0.dia', 4)
            ->assertJsonPath('data.dias.0.plano_pagamento_uuid', $planoUuid)
            ->assertJsonPath('data.dias.0.execucao_dias.6', 7);

        $this->assertDatabaseHas('comercial.tipo_faturamento', [
            'uuid' => $uuid,
            'nome' => 'QUINZENAL',
            'ativo' => true,
        ]);

        $this->assertDatabaseMissing('comercial.tipo_faturamento_dias', [
            'tipo_faturamento_uuid' => $uuid,
            'dias' => 2,
        ]);

        $this->assertDatabaseMissing('comercial.tipo_faturamento_origem_documento', [
            'tipo_faturamento_uuid' => $uuid,
            'nome_origem' => 'EMISSAO',
            'tipo_documento_uuid' => $documentoA,
        ]);
    }

    public function test_store_returns_422_when_dia_has_missing_plano_pagamento_uuid(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');

        $response = $this->postJson(self::BASE_URL, [
            'nome' => 'SEM PLANO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dias.0.plano_pagamento_uuid']);
    }

    public function test_store_returns_422_when_dia_has_invalid_or_inactive_plano_pagamento_uuid(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $planoInativoUuid = $this->insertPlanoPagamento(false);

        $invalidUuidResponse = $this->postJson(self::BASE_URL, [
            'nome' => 'PLANO INVALIDO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => 'nao-e-uuid', 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $invalidUuidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['dias.0.plano_pagamento_uuid']);

        $inactiveResponse = $this->postJson(self::BASE_URL, [
            'nome' => 'PLANO INATIVO',
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'plano_pagamento_uuid' => $planoInativoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $inactiveResponse->assertStatus(422)
            ->assertJsonValidationErrors(['dias.0.plano_pagamento_uuid']);
    }

    public function test_destroy_soft_deletes_tipo_faturamento(): void
    {
        $documentoUuid = $this->insertTipoDocumento('SALDO', 'SD');
        $uuid = $this->insertTipoFaturamento([
            'nome' => 'REMOVER',
            'ativo' => true,
            'origem' => [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$documentoUuid]],
            ],
            'dias' => [
                ['dia' => 2, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
        ]);

        $response = $this->deleteJson(self::BASE_URL . "/{$uuid}");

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
            'ativo' => $payload['ativo'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($payload['origem'] as $origemPayload) {
            foreach ($origemPayload['documentos_uuid'] as $documentoUuid) {
                DB::table('comercial.tipo_faturamento_origem_documento')->insert([
                    'uuid' => (string) Str::uuid(),
                    'tipo_faturamento_uuid' => $uuid,
                    'nome_origem' => $origemPayload['nome_origem'],
                    'tipo_documento_uuid' => $documentoUuid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ($payload['dias'] as $diaPayload) {
            $diaUuid = (string) Str::uuid();

            DB::table('comercial.tipo_faturamento_dias')->insert([
                'uuid' => $diaUuid,
                'tipo_faturamento_uuid' => $uuid,
                'plano_pagamento_uuid' => $diaPayload['plano_pagamento_uuid'] ?? $this->insertPlanoPagamento(),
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

    private function insertPlanoPagamento(bool $ativo = true): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'ativo' => $ativo,
            'nome' => 'PLANO ' . Str::upper(Str::random(5)),
            'parcela_quantidade' => 2,
            'parcela_prazo' => 30,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => $ativo ? null : $now,
        ]);

        return $uuid;
    }

    private function insertTipoDocumento(?string $nome = null, ?string $sigla = null): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome ?? 'DOCUMENTO ' . Str::upper(Str::random(5)),
            'sigla' => $sigla ?? Str::upper(Str::random(4)),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }
}
