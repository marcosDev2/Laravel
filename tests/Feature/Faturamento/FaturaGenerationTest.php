<?php

namespace Tests\Feature\Faturamento;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FaturaGenerationTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/faturamento/faturas';

    private int $sequence = 0;

    public function test_generate_endpoint_creates_lancamento_and_consumo_faturas_for_emissao_rule(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA EMISSAO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO EMISSAO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'SEMANAL EMISSAO',
            [
                ['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
            [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]],
            ]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '10.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $lancamentoItemUuid = $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '100.00');
        $operacaoUuid = $this->createOperacao($lancamentoItemUuid, $pessoaUuid, '2026-04-06', '40.00');

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 2)
            ->assertJsonPath('data.resumo.itens_gerados', 2);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'plano_pagamento_uuid' => $planoUuid,
            'tipo' => 'LANCAMENTO',
            'regra_origem' => 'EMISSAO',
            'valor_bruto' => '100.00',
            'valor_taxa' => '10.00',
            'valor_final' => '110.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'plano_pagamento_uuid' => $planoUuid,
            'tipo' => 'CONSUMO',
            'regra_origem' => 'CONSUMO',
            'valor_bruto' => '40.00',
            'valor_taxa' => '4.00',
            'valor_final' => '44.00',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $lancamentoItemUuid,
            'faturado_transportadora' => true,
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'uuid' => $operacaoUuid,
            'faturado' => true,
        ]);
    }

    public function test_generate_endpoint_only_bills_lancamento_after_consumo_when_rule_is_consumo(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA CONSUMO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO CONSUMO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'SEMANAL CONSUMO',
            [
                ['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
            [
                ['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$tipoDocumentoUuid]],
            ]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '5.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-05', '200.00');

        $beforeConsumptionResponse = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $beforeConsumptionResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 0);

        $lancamentoItemUuid = DB::table('lancamento.lancamento_item')->value('uuid');
        $this->createOperacao($lancamentoItemUuid, $pessoaUuid, '2026-04-06', '50.00');

        $afterConsumptionResponse = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $afterConsumptionResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 2);

        $this->assertDatabaseHas('faturamento.fatura', [
            'tipo' => 'LANCAMENTO',
            'regra_origem' => 'CONSUMO',
            'valor_bruto' => '200.00',
            'valor_taxa' => '10.00',
            'valor_final' => '210.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'tipo' => 'CONSUMO',
            'regra_origem' => 'CONSUMO',
            'valor_bruto' => '50.00',
            'valor_taxa' => '2.50',
            'valor_final' => '52.50',
        ]);
    }

    public function test_generate_endpoint_supports_simulation_without_persisting(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA SIMULACAO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO SIMULACAO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO SIM', 'SS');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'SIMULACAO',
            [['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '3.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '90.00');

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'simular' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.simular', true)
            ->assertJsonPath('data.resumo.faturas_geradas', 1);

        $this->assertDatabaseCount('faturamento.fatura', 0);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'faturado_transportadora' => false,
        ]);
    }

    public function test_generate_endpoint_is_idempotent_and_list_show_expose_generated_faturas(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA LISTAGEM');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO LISTAGEM');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO LIST', 'SL');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'LISTAGEM',
            [['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '2.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '80.00');

        $firstResponse = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);
        $firstResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 1);

        $secondResponse = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);
        $secondResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 0);

        $listResponse = $this->getJson(self::BASE_URL.'?pessoa_uuid='.$pessoaUuid.'&tipo_faturamento_uuid='.$tipoFaturamentoUuid);
        $listResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('data.0.tipo_faturamento_uuid', $tipoFaturamentoUuid)
            ->assertJsonPath('data.0.tipo', 'LANCAMENTO');

        $faturaUuid = $listResponse->json('data.0.uuid');

        $showResponse = $this->getJson(self::BASE_URL.'/'.$faturaUuid);
        $showResponse->assertOk()
            ->assertJsonPath('data.uuid', $faturaUuid)
            ->assertJsonPath('data.itens.0.fato_gerador_tipo', 'LANCAMENTO_ITEM')
            ->assertJsonPath('data.itens.0.valor_total', '81.60');
    }

    public function test_generate_endpoint_returns_error_when_tipo_faturamento_has_day_without_plano_pagamento(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA LEGADO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO LEGADO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO LEGADO', 'SLD');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'LEGADO SEM PLANO',
            [
                ['dia' => 1, 'plano_pagamento_uuid' => null, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]],
            ],
            [
                ['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]],
            ]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '2.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '80.00');

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 0)
            ->assertJsonPath('data.resumo.parametros_com_erro', 1)
            ->assertJsonPath(
                'data.erros.0.erro',
                'Tipo de faturamento sem plano de pagamento configurado em todos os dias.'
            );

        $this->assertDatabaseCount('faturamento.fatura', 0);
    }

    private function createPessoa(string $nome): string
    {
        $this->sequence++;

        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => str_pad((string) (10000000000000 + $this->sequence), 14, '0', STR_PAD_LEFT),
            'pf_pj' => 'PJ',
            'nome' => $nome,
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

        return $uuid;
    }

    private function createEmpresaForPessoa(string $pessoaUuid): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.empresa')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createProdutoServico(string $empresaPessoaUuid, string $nome): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPlanoPagamento(): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => 'PLANO '.Str::upper(Str::random(5)),
            'parcela_quantidade' => 1,
            'parcela_prazo' => 30,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createTipoFaturamentoComAgenda(string $nome, array $dias, array $origens): string
    {
        $uuid = (string) Str::uuid();
        $now = now();
        $defaultPlanoUuid = $this->createPlanoPagamento();

        DB::table('comercial.tipo_faturamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => $nome,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($origens as $origem) {
            foreach ($origem['documentos_uuid'] as $documentoUuid) {
                DB::table('comercial.tipo_faturamento_origem_documento')->insert([
                    'uuid' => (string) Str::uuid(),
                    'tipo_faturamento_uuid' => $uuid,
                    'nome_origem' => $origem['nome_origem'],
                    'tipo_documento_uuid' => $documentoUuid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ($dias as $diaPayload) {
            $diaUuid = (string) Str::uuid();
            DB::table('comercial.tipo_faturamento_dias')->insert([
                'uuid' => $diaUuid,
                'tipo_faturamento_uuid' => $uuid,
                'plano_pagamento_uuid' => array_key_exists('plano_pagamento_uuid', $diaPayload)
                    ? $diaPayload['plano_pagamento_uuid']
                    : $defaultPlanoUuid,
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

    private function createParametroFatura(
        string $pessoaUuid,
        string $_planoPagamentoUuid,
        string $produtoServicoUuid,
        string $tipoFaturamentoUuid,
        string $taxa
    ): string {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.parametros_fatura')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoServicoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => $taxa,
            'ativo' => true,
        ]);

        return $uuid;
    }

    private function createLancamento(string $produtoUuid): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $uuid,
            'numero_doc' => 'DOC-'.Str::upper(Str::random(6)),
            'produto_uuid' => $produtoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createLancamentoItem(
        string $lancamentoUuid,
        string $empresaUuid,
        string $tipoDocumentoUuid,
        string $data,
        string $valor
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $uuid,
            'valor' => $valor,
            'data' => $data,
            'peso_chegada' => '0.000',
            'lancamento_beneficiario_status' => 'A',
            'lancamento_status' => 'A',
            'saldo_residual' => $valor,
            'conferido' => true,
            'valor_taxa_posto_transp' => '0.00',
            'valor_taxa_transportadora' => '0.00',
            'cnpj_cpf_beneficiario' => '00000000000000',
            'token' => 'token-'.Str::lower(Str::random(8)),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'complemento_uuid' => null,
            'empresa_uuid' => $empresaUuid,
            'transportadora_uuid' => null,
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => now(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createOperacao(
        string $lancamentoItemUuid,
        string $beneficiarioUuid,
        string $dataUtilizacao,
        string $valorUtilizado
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('lancamento.operacoes')->insert([
            'uuid' => $uuid,
            'valor_utilizado' => $valorUtilizado,
            'valor_taxa_beneficiario' => '0.00',
            'data_utilizacao' => $dataUtilizacao,
            'faturado' => false,
            'beneficiario_uuid' => $beneficiarioUuid,
            'fatura_uuid' => null,
            'lancamento_item_uuid' => $lancamentoItemUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }
}
