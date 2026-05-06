<?php

namespace Tests\Feature\Faturamento;

use App\Enums\HistoricoTipo;
use App\Jobs\Email\SendEmailJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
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

    public function test_generate_endpoint_integrates_financeiro_for_lancamento_and_consumo_faturas(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA FINANCEIRO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO FINANCEIRO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('FINANCEIRO', 'FN');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'FINANCEIRO',
            [['dia' => 1, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '10.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $lancamentoItemUuid = $this->createLancamentoItem(
            $lancamentoUuid,
            $empresaUuid,
            $tipoDocumentoUuid,
            '2026-04-06',
            '1000.00'
        );
        $this->createOperacao(
            $lancamentoItemUuid,
            $pessoaUuid,
            '2026-04-06',
            '1000.00'
        );

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 2);

        $lancamentoFatura = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo', 'LANCAMENTO')
            ->first();
        $consumoFatura = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo', 'CONSUMO')
            ->first();

        $this->assertNotNull($lancamentoFatura);
        $this->assertNotNull($consumoFatura);

        $this->assertTrue((bool) $lancamentoFatura->financeiro_integrado);
        $this->assertTrue((bool) $consumoFatura->financeiro_integrado);
        $this->assertSame('2026-05-06', $lancamentoFatura->data_vencimento);
        $this->assertSame('2026-05-06', $consumoFatura->data_vencimento);

        $this->assertDatabaseHas('controladoria.financeiro_fatura', [
            'uuid' => $lancamentoFatura->financeiro_fatura_uuid,
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => HistoricoTipo::ENTRADA->value,
            'status' => 'A',
            'valor' => '1100.00',
            'documento' => sprintf('FAT-%s-LANCAMENTO-1/1', $lancamentoFatura->serial),
        ]);

        $this->assertDatabaseHas('controladoria.financeiro_fatura', [
            'uuid' => $consumoFatura->financeiro_fatura_uuid,
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => HistoricoTipo::SAIDA->value,
            'status' => 'A',
            'valor' => '900.00',
            'documento' => sprintf('FAT-%s-CONSUMO-1/1', $consumoFatura->serial),
        ]);

        $this->assertDatabaseHas('faturamento.fatura_financeiro', [
            'fatura_uuid' => $lancamentoFatura->uuid,
            'financeiro_fatura_uuid' => $lancamentoFatura->financeiro_fatura_uuid,
        ]);

        $this->assertDatabaseHas('faturamento.fatura_financeiro', [
            'fatura_uuid' => $consumoFatura->uuid,
            'financeiro_fatura_uuid' => $consumoFatura->financeiro_fatura_uuid,
        ]);
    }

    public function test_generate_endpoint_splits_financeiro_titles_using_plano_pagamento_rules(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA PARCELADA');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO PARCELADO');
        $planoUuid = $this->createPlanoPagamento(3, 30);
        $tipoDocumentoUuid = $this->createTipoDocumento('PARCELADO', 'PC');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'PARCELADO',
            [[
                'dia' => 1,
                'plano_pagamento_uuid' => $planoUuid,
                'execucao_dias' => [1, 2, 3, 4, 5, 6, 7],
            ]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '10.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '100.00');

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 1);

        $fatura = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo', 'LANCAMENTO')
            ->first();

        $parcelas = DB::table('faturamento.fatura_financeiro as ff')
            ->join('controladoria.financeiro_fatura as fin', 'fin.uuid', '=', 'ff.financeiro_fatura_uuid')
            ->where('ff.fatura_uuid', $fatura->uuid)
            ->orderBy('fin.numero_parcela')
            ->get([
                'fin.numero_parcela',
                'fin.total_parcelas',
                'fin.valor',
                'fin.vencimento',
            ]);

        $this->assertCount(3, $parcelas);
        $this->assertSame('2026-05-06', $parcelas[0]->vencimento);
        $this->assertSame('2026-06-05', $parcelas[1]->vencimento);
        $this->assertSame('2026-07-05', $parcelas[2]->vencimento);
        $this->assertSame('36.66', number_format((float) $parcelas[0]->valor, 2, '.', ''));
        $this->assertSame('36.66', number_format((float) $parcelas[1]->valor, 2, '.', ''));
        $this->assertSame('36.68', number_format((float) $parcelas[2]->valor, 2, '.', ''));
        $this->assertSame('2026-05-06', $fatura->data_vencimento);
    }

    public function test_generate_endpoint_blocks_parametro_without_financial_defaults(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA SEM FINANCEIRO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO SEM FINANCEIRO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('SEM FINANCEIRO', 'SF');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'SEM FINANCEIRO',
            [['dia' => 1, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura(
            $pessoaUuid,
            $planoUuid,
            $produtoUuid,
            $tipoFaturamentoUuid,
            '5.00',
            [
                'historico_uuid_lancamento' => null,
                'categoria_financeira_uuid_lancamento' => null,
                'centro_custo_uuid_lancamento' => null,
                'conta_fluxo_uuid_lancamento' => null,
                'historico_uuid_consumo' => null,
                'categoria_financeira_uuid_consumo' => null,
                'centro_custo_uuid_consumo' => null,
                'conta_fluxo_uuid_consumo' => null,
            ]
        );
        $this->createLancamentoItem(
            $this->createLancamento($produtoUuid),
            $empresaUuid,
            $tipoDocumentoUuid,
            '2026-04-06',
            '100.00'
        );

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
                'Parametro de faturamento sem configuracao financeira completa para lancamento e consumo.'
            );

        $this->assertDatabaseCount('faturamento.fatura', 0);
        $this->assertDatabaseCount('controladoria.financeiro_fatura', 0);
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
        $operacaoUuid = $this->createOperacao($lancamentoItemUuid, $pessoaUuid, '2026-04-06', '50.00');

        $afterConsumptionResponse = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $afterConsumptionResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 2)
            ->assertJsonPath('data.resumo.parametros_com_erro', 0);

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

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'fato_gerador_tipo' => 'OPERACAO',
            'operacao_uuid' => $operacaoUuid,
            'lancamento_item_uuid' => null,
            'valor_origem' => '50.00',
            'valor_total' => '52.50',
        ]);

        $this->assertDatabaseMissing('faturamento.fatura_item', [
            'fato_gerador_tipo' => 'OPERACAO',
            'operacao_uuid' => $operacaoUuid,
            'lancamento_item_uuid' => $lancamentoItemUuid,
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
        $numeroDocumento = 'DOC-SIM-001';
        $lancamentoUuid = $this->createLancamento($produtoUuid, $numeroDocumento);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '90.00');

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
            'simular' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.simular', true)
            ->assertJsonPath('data.resumo.faturas_geradas', 1)
            ->assertJsonPath('data.faturas.0.serial', null)
            ->assertJsonPath('data.faturas.0.itens.0.tipo_documento_nome', 'SALDO SIM')
            ->assertJsonPath('data.faturas.0.itens.0.numero_documento', $numeroDocumento);

        $this->assertDatabaseCount('faturamento.fatura', 0);
        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'faturado_transportadora' => false,
        ]);
    }

    public function test_generate_endpoint_ignores_lancamento_items_already_present_in_fatura_item_even_with_stale_flags(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA REPROCESSO LANCAMENTO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO REPROCESSO LANCAMENTO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO REPROCESSO', 'SR');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'REPROCESSO LANCAMENTO',
            [['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '2.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid, 'DOC-REPROC-LAN-001');
        $lancamentoItemUuid = $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '100.00');

        $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ])->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 1);

        DB::table('lancamento.lancamento_item')
            ->where('uuid', $lancamentoItemUuid)
            ->update([
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'updated_at' => now(),
            ]);

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 0)
            ->assertJsonPath('data.resumo.parametros_com_erro', 0)
            ->assertJsonCount(0, 'data.erros');
    }

    public function test_generate_endpoint_ignores_operacoes_already_present_in_fatura_item_even_with_stale_flags(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA REPROCESSO CONSUMO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO REPROCESSO CONSUMO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO REPROCESSO', 'AR');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'REPROCESSO CONSUMO',
            [['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'CONSUMO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '5.00');
        $lancamentoUuid = $this->createLancamento($produtoUuid, 'DOC-REPROC-CON-001');
        $lancamentoItemUuid = $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-05', '200.00');
        $operacaoUuid = $this->createOperacao($lancamentoItemUuid, $pessoaUuid, '2026-04-06', '50.00');

        $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ])->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 2);

        DB::table('lancamento.lancamento_item')
            ->where('uuid', $lancamentoItemUuid)
            ->update([
                'faturado_transportadora' => false,
                'fatura_transportadora_uuid' => null,
                'updated_at' => now(),
            ]);

        DB::table('lancamento.operacoes')
            ->where('uuid', $operacaoUuid)
            ->update([
                'faturado' => false,
                'fatura_uuid' => null,
                'updated_at' => now(),
            ]);

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 0)
            ->assertJsonPath('data.resumo.parametros_com_erro', 0)
            ->assertJsonCount(0, 'data.erros');
    }

    public function test_generate_endpoint_uses_effective_header_tax_for_consumo_fatura_with_mixed_operation_snapshots(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA SNAPSHOT MISTO');
        $empresaUuid = $this->createEmpresaForPessoa($pessoaUuid);
        $produtoUuid = $this->createProdutoServico($pessoaUuid, 'PRODUTO SNAPSHOT MISTO');
        $planoUuid = $this->createPlanoPagamento();
        $tipoDocumentoUuid = $this->createTipoDocumento('CONSUMO APP', 'CA');
        $tipoFaturamentoUuid = $this->createTipoFaturamentoComAgenda(
            'SNAPSHOT MISTO',
            [['dia' => 1, 'plano_pagamento_uuid' => $planoUuid, 'execucao_dias' => [1, 2, 3, 4, 5, 6, 7]]],
            [['nome_origem' => 'EMISSAO', 'documentos_uuid' => [$tipoDocumentoUuid]]]
        );

        $this->createParametroFatura($pessoaUuid, $planoUuid, $produtoUuid, $tipoFaturamentoUuid, '2.50');

        $lancamentoAUuid = $this->createLancamento($produtoUuid, 'DOC-SNAP-A');
        $lancamentoAItemUuid = $this->createLancamentoItem($lancamentoAUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '100.00');
        $this->createOperacao($lancamentoAItemUuid, $pessoaUuid, '2026-04-06', '100.00', '0.80', '0.80');

        $lancamentoBUuid = $this->createLancamento($produtoUuid, 'DOC-SNAP-B');
        $lancamentoBItemUuid = $this->createLancamentoItem($lancamentoBUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '100.00');
        $this->createOperacao($lancamentoBItemUuid, $pessoaUuid, '2026-04-06', '100.00', '1.20', '1.20');

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 2);

        $consumoFatura = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', $pessoaUuid)
            ->where('tipo', 'CONSUMO')
            ->first();

        $this->assertNotNull($consumoFatura);
        $this->assertSame('1.00', number_format((float) $consumoFatura->taxa_snapshot, 2, '.', ''));
        $this->assertSame('2.00', number_format((float) $consumoFatura->valor_taxa, 2, '.', ''));
        $this->assertSame('200.00', number_format((float) $consumoFatura->valor_bruto, 2, '.', ''));
    }

    public function test_generate_endpoint_is_idempotent_and_list_show_expose_generated_faturas(): void
    {
        $pessoaUuid = $this->createPessoa('PESSOA LISTAGEM', 'FANTASIA LISTAGEM');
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
        $numeroDocumento = 'DOC-LIST-001';
        $lancamentoUuid = $this->createLancamento($produtoUuid, $numeroDocumento);
        $this->createLancamentoItem($lancamentoUuid, $empresaUuid, $tipoDocumentoUuid, '2026-04-06', '80.00');

        $firstResponse = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => '2026-04-06',
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoUuid,
        ]);
        $serialGerado = $firstResponse->json('data.faturas.0.serial');

        $firstResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_geradas', 1)
            ->assertJsonPath('data.faturas.0.pessoa_nome', 'FANTASIA LISTAGEM');

        $this->assertIsInt($serialGerado);
        $this->assertGreaterThan(0, $serialGerado);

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
            ->assertJsonPath('data.0.serial', $serialGerado)
            ->assertJsonPath('data.0.pessoa_uuid', $pessoaUuid)
            ->assertJsonPath('data.0.pessoa_nome', 'FANTASIA LISTAGEM')
            ->assertJsonPath('data.0.tipo_faturamento_uuid', $tipoFaturamentoUuid)
            ->assertJsonPath('data.0.tipo', 'LANCAMENTO');

        $faturaUuid = $listResponse->json('data.0.uuid');

        $showResponse = $this->getJson(self::BASE_URL.'/'.$faturaUuid);
        $showResponse->assertOk()
            ->assertJsonPath('data.uuid', $faturaUuid)
            ->assertJsonPath('data.serial', $serialGerado)
            ->assertJsonPath('data.pessoa_nome', 'FANTASIA LISTAGEM')
            ->assertJsonPath('data.itens.0.fato_gerador_tipo', 'LANCAMENTO_ITEM')
            ->assertJsonPath('data.itens.0.numero_documento', $numeroDocumento)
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

    private function createPessoa(string $nome, ?string $nomeFantasia = null): string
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

        if ($nomeFantasia !== null) {
            DB::table('crm.juridica')->insert([
                'pessoa_uuid' => $uuid,
                'uuid' => (string) Str::uuid(),
                'nome_fantasia' => $nomeFantasia,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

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

    private function createPessoaEmail(
        string $pessoaUuid,
        string $email,
        bool $principal = false,
        bool $ativo = true,
        ?string $tipo = null
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.email')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'tipo' => $tipo,
            'email' => $email,
            'principal' => $principal,
            'ativo' => $ativo,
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

    private function createPlanoPagamento(int $parcelaQuantidade = 1, int $parcelaPrazo = 30): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'ativo' => true,
            'nome' => 'PLANO '.Str::upper(Str::random(5)),
            'parcela_quantidade' => $parcelaQuantidade,
            'parcela_prazo' => $parcelaPrazo,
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
        string $taxa,
        ?array $financialConfig = null
    ): string {
        $uuid = (string) Str::uuid();
        $financialConfig = $financialConfig ?? $this->defaultFinancialConfig();

        DB::table('faturamento.parametros_fatura')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoServicoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'taxa' => $taxa,
            'historico_uuid_lancamento' => $financialConfig['historico_uuid_lancamento'],
            'categoria_financeira_uuid_lancamento' => $financialConfig['categoria_financeira_uuid_lancamento'],
            'centro_custo_uuid_lancamento' => $financialConfig['centro_custo_uuid_lancamento'],
            'conta_fluxo_uuid_lancamento' => $financialConfig['conta_fluxo_uuid_lancamento'],
            'historico_uuid_consumo' => $financialConfig['historico_uuid_consumo'],
            'categoria_financeira_uuid_consumo' => $financialConfig['categoria_financeira_uuid_consumo'],
            'centro_custo_uuid_consumo' => $financialConfig['centro_custo_uuid_consumo'],
            'conta_fluxo_uuid_consumo' => $financialConfig['conta_fluxo_uuid_consumo'],
            'ativo' => true,
        ]);

        return $uuid;
    }

    /**
     * @return array<string, string>
     */
    private function defaultFinancialConfig(): array
    {
        return array_merge(
            $this->createFinancialSideConfig('lancamento', HistoricoTipo::ENTRADA),
            $this->createFinancialSideConfig('consumo', HistoricoTipo::SAIDA)
        );
    }

    /**
     * @return array<string, string>
     */
    private function createFinancialSideConfig(string $suffix, HistoricoTipo $tipo): array
    {
        $historicoUuid = $this->createHistoricoFinanceiro($suffix, $tipo);

        return [
            "historico_uuid_{$suffix}" => $historicoUuid,
            "categoria_financeira_uuid_{$suffix}" => $this->createCategoriaFinanceira($historicoUuid, $suffix, $tipo),
            "centro_custo_uuid_{$suffix}" => $this->createCentroCusto($suffix),
            "conta_fluxo_uuid_{$suffix}" => $this->createContaFluxo($suffix),
        ];
    }

    private function createHistoricoFinanceiro(string $label, HistoricoTipo $tipo): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.historico')->insert([
            'uuid' => $uuid,
            'tipo' => $tipo->value,
            'descricao' => 'HISTORICO '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'conta_debito_uuid' => null,
            'conta_credito_uuid' => null,
            'created_by' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createCategoriaFinanceira(string $historicoUuid, string $label, HistoricoTipo $tipo): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.financeiro_categoria')->insert([
            'uuid' => $uuid,
            'historico_uuid' => $historicoUuid,
            'descricao' => 'CATEGORIA '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'tipo' => $tipo->value,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createCentroCusto(string $label): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.centro_de_custo')->insert([
            'uuid' => $uuid,
            'descricao' => 'CENTRO '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createContaFluxo(string $label): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('controladoria.plano_de_contas')->insert([
            'uuid' => $uuid,
            'natureza_da_conta' => 1,
            'indice' => '1.'.str_pad((string) (++$this->sequence), 3, '0', STR_PAD_LEFT),
            'descricao' => 'CONTA '.Str::upper($label).' '.Str::upper(Str::random(4)),
            'conta_sintetica' => false,
            'conta_fluxo' => true,
            'conta_bancaria' => false,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createLancamento(string $produtoUuid, ?string $numeroDoc = null): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $uuid,
            'numero_doc' => $numeroDoc ?? 'DOC-'.Str::upper(Str::random(6)),
            'produto_uuid' => $produtoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createPersistedFatura(
        int $serial,
        string $pessoaUuid,
        string $produtoServicoUuid,
        string $parametroFaturaUuid,
        string $planoPagamentoUuid,
        string $tipoFaturamentoUuid,
        string $data,
        string $status,
        string $tipo = 'LANCAMENTO',
        string $regraOrigem = 'EMISSAO',
        string $taxaSnapshot = '2.50',
        string $valorBruto = '100.00',
        string $valorTaxa = '2.50',
        string $valorFinal = '102.50'
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.fatura')->insert([
            'uuid' => $uuid,
            'serial' => $serial,
            'pessoa_uuid' => $pessoaUuid,
            'produto_servicos_uuid' => $produtoServicoUuid,
            'parametro_fatura_uuid' => $parametroFaturaUuid,
            'plano_pagamento_uuid' => $planoPagamentoUuid,
            'tipo_faturamento_uuid' => $tipoFaturamentoUuid,
            'data' => $data,
            'regra_origem' => $regraOrigem,
            'tipo' => $tipo,
            'status' => $status,
            'periodo_inicio' => $data,
            'periodo_fim' => $data,
            'data_vencimento' => null,
            'taxa_snapshot' => $taxaSnapshot,
            'valor_bruto' => $valorBruto,
            'valor_taxa' => $valorTaxa,
            'valor_final' => $valorFinal,
            'envio_valor' => $valorFinal,
            'financeiro_integrado' => false,
            'financeiro_fatura_uuid' => null,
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
        string $valorUtilizado,
        ?string $taxaPercentualSnapshot = null,
        ?string $valorTaxaBeneficiario = null
    ): string {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('lancamento.operacoes')->insert([
            'uuid' => $uuid,
            'valor_utilizado' => $valorUtilizado,
            'valor_taxa_beneficiario' => $valorTaxaBeneficiario ?? '0.00',
            'taxa_percentual_snapshot' => $taxaPercentualSnapshot,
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
