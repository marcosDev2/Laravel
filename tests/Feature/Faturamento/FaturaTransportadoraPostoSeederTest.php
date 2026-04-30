<?php

namespace Tests\Feature\Faturamento;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Database\Seeders\Faturamento\FaturaTransportadoraPostoSeeder;
use Database\Seeders\Faturamento\FaturaTransportadoraPostoSeedHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaturaTransportadoraPostoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/faturamento/faturas';

    public function test_seed_generates_billing_for_transportadora_launch_and_posto_consumption(): void
    {
        $this->seed(FaturaTransportadoraPostoSeeder::class);

        $response = $this->postJson(self::BASE_URL.'/gerar', [
            'data_referencia' => FaturaTransportadoraPostoSeedHelper::REFERENCIA_DATA,
        ]);

        $transportadoraUuid = FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_TRANSPORTADORA);
        $postoUuid = FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PESSOA_POSTO);

        $response->assertOk()
            ->assertJsonPath('data.resumo.parametros_considerados', 2)
            ->assertJsonPath('data.resumo.parametros_agendados', 2)
            ->assertJsonPath('data.resumo.parametros_com_erro', 0)
            ->assertJsonPath('data.resumo.faturas_geradas', 4)
            ->assertJsonPath('data.resumo.itens_gerados', 10)
            ->assertJsonPath('data.resumo.valor_bruto_total', '1750.00')
            ->assertJsonPath('data.resumo.valor_taxa_total', '54.00')
            ->assertJsonPath('data.resumo.valor_final_total', '1804.00');

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => $transportadoraUuid,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
            'parametro_fatura_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PARAMETRO_TRANSPORTADORA),
            'tipo' => 'LANCAMENTO',
            'regra_origem' => 'EMISSAO',
            'valor_bruto' => '700.00',
            'valor_taxa' => '14.00',
            'valor_final' => '714.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => $transportadoraUuid,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
            'parametro_fatura_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PARAMETRO_TRANSPORTADORA),
            'tipo' => 'CONSUMO',
            'regra_origem' => 'CONSUMO',
            'valor_bruto' => '100.00',
            'valor_taxa' => '2.00',
            'valor_final' => '102.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => $postoUuid,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
            'parametro_fatura_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PARAMETRO_POSTO),
            'tipo' => 'LANCAMENTO',
            'regra_origem' => 'CONSUMO',
            'valor_bruto' => '650.00',
            'valor_taxa' => '26.00',
            'valor_final' => '676.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura', [
            'pessoa_uuid' => $postoUuid,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
            'parametro_fatura_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::PARAMETRO_POSTO),
            'tipo' => 'CONSUMO',
            'regra_origem' => 'CONSUMO',
            'valor_bruto' => '300.00',
            'valor_taxa' => '12.00',
            'valor_final' => '312.00',
        ]);

        $this->assertSame(
            0,
            DB::table('faturamento.fatura')
                ->whereIn('pessoa_uuid', [
                    ConferenciaSeedHelper::BENEFICIARIO_A,
                    ConferenciaSeedHelper::BENEFICIARIO_B,
                ])
                ->count()
        );

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'lancamento_item_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::itemTransportadoraSeed(1)),
            'valor_origem' => '100.00',
            'valor_taxa' => '2.00',
            'valor_total' => '102.00',
        ]);

        $this->assertDatabaseHas('faturamento.fatura_item', [
            'operacao_uuid' => FaturaTransportadoraPostoSeedHelper::uuid(FaturaTransportadoraPostoSeedHelper::operacaoPostoSeed(1)),
            'valor_origem' => '120.00',
            'valor_taxa' => '4.80',
            'valor_total' => '124.80',
        ]);
    }
}
