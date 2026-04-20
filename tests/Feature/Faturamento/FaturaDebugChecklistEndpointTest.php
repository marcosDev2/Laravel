<?php

namespace Tests\Feature\Faturamento;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Database\Seeders\Faturamento\FaturaOperacionalSeedHelper;
use Database\Seeders\Faturamento\FaturaOperacionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaturaDebugChecklistEndpointTest extends TestCase
{
    use RefreshDatabase;

    private const DEBUG_URL = '/api/faturamento/faturas/debug/checklist';
    private const GERAR_URL = '/api/faturamento/faturas/gerar';

    public function test_debug_endpoint_shows_billable_items_before_generation_and_billed_faturas_after_generation(): void
    {
        $this->seed(FaturaOperacionalSeeder::class);

        $beforeResponse = $this->postJson(self::DEBUG_URL, [
            'data_referencia' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
        ]);

        $beforeResponse->assertOk()
            ->assertJsonPath('data.resumo.parametros_considerados', 2)
            ->assertJsonPath('data.resumo.faturas_elegiveis', 4)
            ->assertJsonPath('data.resumo.faturas_faturadas', 0);

        $beforeContexts = collect($beforeResponse->json('data.contextos'));
        $beforeEmissao = $beforeContexts->firstWhere(
            'parametro_fatura_uuid',
            FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO)
        );
        $beforeConsumo = $beforeContexts->firstWhere(
            'parametro_fatura_uuid',
            FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO)
        );

        $this->assertNotNull($beforeEmissao);
        $this->assertNotNull($beforeConsumo);
        $this->assertSame(2, $beforeEmissao['pode_faturar']['faturas_count']);
        $this->assertSame(18, $beforeEmissao['pode_faturar']['itens_count']);
        $this->assertSame(0, $beforeEmissao['faturado']['faturas_count']);
        $this->assertSame('LANCAMENTO', $beforeEmissao['pode_faturar']['faturas'][0]['tipo']);
        $this->assertSame('CONSUMO', $beforeEmissao['pode_faturar']['faturas'][1]['tipo']);
        $this->assertSame(2, $beforeConsumo['pode_faturar']['faturas_count']);
        $this->assertSame(14, $beforeConsumo['pode_faturar']['itens_count']);
        $this->assertSame(0, $beforeConsumo['faturado']['faturas_count']);

        $this->postJson(self::GERAR_URL, [
            'data_referencia' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
        ])->assertOk();

        $afterResponse = $this->postJson(self::DEBUG_URL, [
            'data_referencia' => FaturaOperacionalSeedHelper::REFERENCIA_DATA,
        ]);

        $afterResponse->assertOk()
            ->assertJsonPath('data.resumo.faturas_elegiveis', 0)
            ->assertJsonPath('data.resumo.faturas_faturadas', 4);

        $afterContexts = collect($afterResponse->json('data.contextos'));
        $afterEmissao = $afterContexts->firstWhere(
            'parametro_fatura_uuid',
            FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_EMISSAO)
        );
        $afterConsumo = $afterContexts->firstWhere(
            'parametro_fatura_uuid',
            FaturaOperacionalSeedHelper::uuid(FaturaOperacionalSeedHelper::PARAMETRO_CONSUMO)
        );

        $this->assertNotNull($afterEmissao);
        $this->assertNotNull($afterConsumo);
        $this->assertSame(0, $afterEmissao['pode_faturar']['faturas_count']);
        $this->assertSame(2, $afterEmissao['faturado']['faturas_count']);
        $this->assertSame(18, $afterEmissao['faturado']['itens_count']);
        $this->assertSame(ConferenciaSeedHelper::BENEFICIARIO_A, $afterEmissao['faturado']['faturas'][0]['pessoa_uuid']);
        $this->assertSame('LANCAMENTO', $afterEmissao['faturado']['faturas'][0]['tipo']);
        $this->assertSame('CONSUMO', $afterEmissao['faturado']['faturas'][1]['tipo']);
        $this->assertSame(0, $afterConsumo['pode_faturar']['faturas_count']);
        $this->assertSame(2, $afterConsumo['faturado']['faturas_count']);
        $this->assertSame(14, $afterConsumo['faturado']['itens_count']);
        $this->assertSame(ConferenciaSeedHelper::BENEFICIARIO_B, $afterConsumo['faturado']['faturas'][0]['pessoa_uuid']);
    }
}
