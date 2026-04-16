<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PipelineSlaFunilCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_all_funis_with_configuration_status(): void
    {
        $now = now();

        DB::table('comercial.pipeline_sla_funil')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'funil' => 1,
                'dias' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'funil' => 4,
                'dias' => 7,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/sla-funis');

        $response->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonFragment([
                'funil' => 1,
                'funil_titulo' => 'Prospeccao',
                'dias' => 3,
                'configurado' => true,
            ])
            ->assertJsonFragment([
                'funil' => 2,
                'funil_titulo' => 'Proposta',
                'dias' => null,
                'configurado' => false,
            ])
            ->assertJsonFragment([
                'funil' => 4,
                'funil_titulo' => 'Analise de Credito',
                'dias' => 7,
                'configurado' => true,
            ]);
    }

    public function test_store_creates_sla_for_funil(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/sla-funis', [
            'funil' => 2,
            'dias' => 5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.funil', 2)
            ->assertJsonPath('data.funil_titulo', 'Proposta')
            ->assertJsonPath('data.dias', 5)
            ->assertJsonPath('data.configurado', true);

        $this->assertDatabaseHas('comercial.pipeline_sla_funil', [
            'funil' => 2,
            'dias' => 5,
        ]);
    }

    public function test_store_returns_422_when_funil_already_has_sla(): void
    {
        $now = now();

        DB::table('comercial.pipeline_sla_funil')->insert([
            'uuid' => (string) Str::uuid(),
            'funil' => 3,
            'dias' => 4,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/sla-funis', [
            'funil' => 3,
            'dias' => 8,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Ja existe um SLA configurado para este funil.');
    }

    public function test_update_updates_only_dias(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.pipeline_sla_funil')->insert([
            'uuid' => $uuid,
            'funil' => 4,
            'dias' => 6,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/tabela-de-apoio/sla-funis/{$uuid}", [
            'dias' => 9,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.funil', 4)
            ->assertJsonPath('data.dias', 9);

        $this->assertDatabaseHas('comercial.pipeline_sla_funil', [
            'uuid' => $uuid,
            'funil' => 4,
            'dias' => 9,
        ]);
    }

    public function test_destroy_route_is_not_available_for_sla(): void
    {
        $response = $this->deleteJson('/api/comercial/tabela-de-apoio/sla-funis/' . Str::uuid());

        $response->assertMethodNotAllowed();
    }
}
