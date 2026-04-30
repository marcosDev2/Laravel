<?php

namespace Tests\Feature\Faturamento;

use Database\Seeders\Faturamento\ConferenciaSeedHelper;
use Database\Seeders\Faturamento\ConferenciaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConferenciaProdutoServicoSchemaRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_resolves_produto_nome_from_comercial_schema(): void
    {
        $this->seed(ConferenciaSeeder::class);
        $this->seedLegacyProdutoServicosWithWrongNames();

        $response = $this->getJson('/api/faturamento/conferencia');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links', 'resumo_periodo']);

        $lancamentos = $this->extractLancamentos($response->json('data'));

        $this->assertNotEmpty($lancamentos);
        $this->assertNotNull($lancamentos->first()['produto_nome'] ?? null);
        $this->assertContains($lancamentos->first()['produto_nome'], $this->expectedProdutoNames());
        $this->assertNotContains('LEGACY CIOT', $lancamentos->pluck('produto_nome')->all());

        $transportadoras = $this->extractTransportadoras($response->json('data'));
        $this->assertNotEmpty($transportadoras);
        $this->assertNotNull($transportadoras->first()['cpf_cnpj_transportadora'] ?? null);
    }

    public function test_show_resolves_produto_nome_from_comercial_schema(): void
    {
        $this->seed(ConferenciaSeeder::class);
        $this->seedLegacyProdutoServicosWithWrongNames();

        $uuid = DB::table('lancamento.lancamento_item')->value('uuid');

        $response = $this->getJson("/api/faturamento/conferencia/lancamentos/{$uuid}");

        $response->assertOk()
            ->assertJsonStructure(['data'])
            ->assertJsonPath('data.uuid', $uuid);

        $this->assertContains($response->json('data.produto_nome'), $this->expectedProdutoNames());
        $this->assertNotSame('LEGACY CIOT', $response->json('data.produto_nome'));
    }

    private function seedLegacyProdutoServicosWithWrongNames(): void
    {
        $now = now();

        DB::table('faturamento.produto_servicos')->upsert([
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_CIOT,
                'nome' => 'LEGACY CIOT',
                'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_A,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_FRETE_DIGITAL,
                'nome' => 'LEGACY FRETE DIGITAL',
                'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_A,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => ConferenciaSeedHelper::PRODUTO_DOC_FRETE,
                'nome' => 'LEGACY DOCUMENTO DE FRETE',
                'empresa_uuid' => ConferenciaSeedHelper::EMPRESA_A,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['uuid'], ['nome', 'empresa_uuid', 'updated_at']);
    }

    private function extractLancamentos(array $data): Collection
    {
        return collect($data)
            ->flatMap(fn (array $beneficiario) => collect($beneficiario['transportadoras'] ?? []))
            ->flatMap(fn (array $transportadora) => collect($transportadora['lancamentos'] ?? []))
            ->values();
    }

    private function extractTransportadoras(array $data): Collection
    {
        return collect($data)
            ->flatMap(fn (array $beneficiario) => collect($beneficiario['transportadoras'] ?? []))
            ->values();
    }

    private function expectedProdutoNames(): array
    {
        return [
            'CIOT',
            'FRETE DIGITAL',
            'DOCUMENTO DE FRETE',
        ];
    }
}
