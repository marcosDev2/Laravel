<?php

namespace Tests\Feature\Faturamento;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Database\Seeders\Faturamento\FaturaOperacionalSeedHelper;
use Database\Seeders\Faturamento\FaturaOperacionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaturaSeededBillingChecklistTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/faturamento/faturas';

    public function test_seeded_billing_scenarios_show_what_is_billable_and_what_was_billed(): void
    {
        $this->seed(FaturaOperacionalSeeder::class);

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.resumo.parametros_considerados', 2)
            ->assertJsonPath('data.resumo.parametros_agendados', 2)
            ->assertJsonPath('data.resumo.parametros_com_erro', 0)
            ->assertJsonPath('data.resumo.faturas_geradas', 4)
            ->assertJsonPath('data.resumo.itens_gerados', 32)
            ->assertJsonPath('data.resumo.valor_bruto_total', '15300.00')
            ->assertJsonPath('data.resumo.valor_taxa_total', '458.77')
            ->assertJsonPath('data.resumo.valor_final_total', '15758.77');

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
            'parametro_fatura_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO),
            'tipo' => 'LANCAMENTO',
            'regra_origem' => 'EMISSAO',
            'periodo_inicio' => '2026-04-01',
            'periodo_fim' => '2026-04-05',
            'valor_bruto' => '7750.00',
            'valor_taxa' => '193.75',
            'valor_final' => '7943.75',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
            'parametro_fatura_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO),
            'tipo' => 'CONSUMO',
            'regra_origem' => 'CONSUMO',
            'periodo_inicio' => '2026-04-06',
            'periodo_fim' => '2026-04-06',
            'valor_bruto' => '1450.00',
            'valor_taxa' => '36.26',
            'valor_final' => '1486.26',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
            'parametro_fatura_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO),
            'tipo' => 'LANCAMENTO',
            'regra_origem' => 'CONSUMO',
            'periodo_inicio' => '2026-04-01',
            'periodo_fim' => '2026-04-05',
            'valor_bruto' => '3050.00',
            'valor_taxa' => '114.38',
            'valor_final' => '3164.38',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
            'parametro_fatura_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO),
            'tipo' => 'CONSUMO',
            'regra_origem' => 'CONSUMO',
            'periodo_inicio' => '2026-04-06',
            'periodo_fim' => '2026-04-06',
            'valor_bruto' => '3050.00',
            'valor_taxa' => '114.38',
            'valor_final' => '3164.38',
        ]);

        $emissaoLancamentoFaturaUuid = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', ConferenciaSeedHelper::BENEFICIARIO_A)
            ->where('produto_servicos_uuid', ConferenciaSeedHelper::PRODUTO_DOC_FRETE)
            ->where('tipo', 'LANCAMENTO')
            ->value('uuid');

        $emissaoConsumoFaturaUuid = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', ConferenciaSeedHelper::BENEFICIARIO_A)
            ->where('produto_servicos_uuid', ConferenciaSeedHelper::PRODUTO_DOC_FRETE)
            ->where('tipo', 'CONSUMO')
            ->value('uuid');

        $consumoLancamentoFaturaUuid = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', ConferenciaSeedHelper::BENEFICIARIO_B)
            ->where('produto_servicos_uuid', ConferenciaSeedHelper::PRODUTO_CIOT)
            ->where('tipo', 'LANCAMENTO')
            ->value('uuid');

        $consumoConsumoFaturaUuid = DB::table('faturamento.fatura')
            ->where('pessoa_uuid', ConferenciaSeedHelper::BENEFICIARIO_B)
            ->where('produto_servicos_uuid', ConferenciaSeedHelper::PRODUTO_CIOT)
            ->where('tipo', 'CONSUMO')
            ->value('uuid');

        $this->assertNotNull($emissaoLancamentoFaturaUuid);
        $this->assertNotNull($emissaoConsumoFaturaUuid);
        $this->assertNotNull($consumoLancamentoFaturaUuid);
        $this->assertNotNull($consumoConsumoFaturaUuid);

        $this->assertSame(12, DB::table('faturamento.fatura_item')
            ->where('fatura_uuid', $emissaoLancamentoFaturaUuid)
            ->count());
        $this->assertSame(6, DB::table('faturamento.fatura_item')
            ->where('fatura_uuid', $emissaoConsumoFaturaUuid)
            ->count());
        $this->assertSame(7, DB::table('faturamento.fatura_item')
            ->where('fatura_uuid', $consumoLancamentoFaturaUuid)
            ->count());
        $this->assertSame(7, DB::table('faturamento.fatura_item')
            ->where('fatura_uuid', $consumoConsumoFaturaUuid)
            ->count());

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'fatura_uuid' => $emissaoLancamentoFaturaUuid,
            'fato_gerador_tipo' => 'LANCAMENTO_ITEM',
            'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_1),
            'operacao_uuid' => null,
            'valor_origem' => '1200.00',
            'valor_taxa' => '30.00',
            'valor_total' => '1230.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'fatura_uuid' => $emissaoLancamentoFaturaUuid,
            'fato_gerador_tipo' => 'LANCAMENTO_ITEM',
            'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_2),
            'operacao_uuid' => null,
            'valor_origem' => '800.00',
            'valor_taxa' => '20.00',
            'valor_total' => '820.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'fatura_uuid' => $emissaoConsumoFaturaUuid,
            'fato_gerador_tipo' => 'OPERACAO',
            'lancamento_item_uuid' => null,
            'operacao_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_EMISSAO_1),
            'valor_origem' => '450.00',
            'valor_taxa' => '11.25',
            'valor_total' => '461.25',
        ]);

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'fatura_uuid' => $consumoLancamentoFaturaUuid,
            'fato_gerador_tipo' => 'LANCAMENTO_ITEM',
            'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_1),
            'operacao_uuid' => null,
            'valor_origem' => '650.00',
            'valor_taxa' => '24.38',
            'valor_total' => '674.38',
        ]);

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'fatura_uuid' => $consumoConsumoFaturaUuid,
            'fato_gerador_tipo' => 'OPERACAO',
            'lancamento_item_uuid' => null,
            'operacao_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_CONSUMO_1),
            'valor_origem' => '650.00',
            'valor_taxa' => '24.38',
            'valor_total' => '674.38',
        ]);

        $this->assertDatabaseMissing('faturamento.fatura_item', [
            'lancamento_item_uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_2),
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_1),
            'faturado_transportadora' => true,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_2),
            'faturado_transportadora' => true,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_1),
            'faturado_transportadora' => true,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_2),
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
        ]);

        $this->assertSame(
            5,
            DB::table('lancamento.lancamento_item')
                ->where('empresa_uuid', ConferenciaSeedHelper::EMPRESA_B)
                ->where(function ($query) {
                    $query->where('faturado_transportadora', false)
                        ->orWhereNull('faturado_transportadora');
                })
                ->count()
        );

        $this->assertDatabaseHas('lancamento.operacoes', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_EMISSAO_1),
            'faturado' => true,
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_CONSUMO_1),
            'faturado' => true,
        ]);
    }
}
