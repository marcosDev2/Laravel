<?php

namespace Tests\Feature\Faturamento;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Database\Seeders\Faturamento\FaturaOperacionalSeeder;
use Database\Seeders\Faturamento\FaturaOperacionalSeedHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaturaOperacionalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fatura_operacional_seeder_creates_manual_test_scenarios(): void
    {
        $this->seed(FaturaOperacionalSeeder::class);

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO),
            'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
            'taxa_pagamento_agencia' => '1.25',
            'historico_uuid_lancamento' => FaturaOperacionalSeedHelper::uuid('faturamento.operacional.financeiro.emissao.historico.lancamento'),
            'historico_uuid_consumo' => FaturaOperacionalSeedHelper::uuid('faturamento.operacional.financeiro.emissao.historico.consumo'),
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('faturamento.parametros_fatura', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO),
            'pessoa_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
            'produto_servicos_uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
            'taxa_pagamento_agencia' => '1.80',
            'historico_uuid_lancamento' => FaturaOperacionalSeedHelper::uuid('faturamento.operacional.financeiro.consumo.historico.lancamento'),
            'historico_uuid_consumo' => FaturaOperacionalSeedHelper::uuid('faturamento.operacional.financeiro.consumo.historico.consumo'),
            'ativo' => true,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_EMISSAO_1),
            'lancamento_status' => 'A',
            'conferido' => true,
            'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_SD,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::ITEM_CONSUMO_1),
            'lancamento_status' => 'A',
            'conferido' => true,
            'tipo_documento_uuid' => ConferenciaSeedHelper::TIPO_AD,
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_EMISSAO_1),
            'beneficiario_uuid' => ConferenciaSeedHelper::BENEFICIARIO_A,
            'faturado' => false,
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'uuid' => FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::OPERACAO_CONSUMO_1),
            'beneficiario_uuid' => ConferenciaSeedHelper::BENEFICIARIO_B,
            'faturado' => false,
        ]);

        $this->assertSame(
            FaturaOperacionalSeedHelper::TOTAL_ITENS_EMISSAO + FaturaOperacionalSeedHelper::TOTAL_ITENS_CONSUMO,
            DB::table('lancamento.lancamento')->count()
        );

        $this->assertSame(
            FaturaOperacionalSeedHelper::TOTAL_ITENS_EMISSAO + FaturaOperacionalSeedHelper::TOTAL_ITENS_CONSUMO,
            DB::table('lancamento.lancamento_item')->count()
        );

        $this->assertSame(
            FaturaOperacionalSeedHelper::TOTAL_OPERACOES_EMISSAO + FaturaOperacionalSeedHelper::TOTAL_OPERACOES_CONSUMO,
            DB::table('lancamento.operacoes')->count()
        );
    }
}
