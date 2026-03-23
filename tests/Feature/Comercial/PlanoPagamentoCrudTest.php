<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanoPagamentoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'A VISTA',
                'ativo' => true,
                'parcela_quantidade' => 1,
                'parcela_prazo' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => '30/60/90',
                'ativo' => false,
                'parcela_quantidade' => 3,
                'parcela_prazo' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/planos-pagamento');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_nome_and_ativo(): void
    {
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'A VISTA',
                'ativo' => true,
                'parcela_quantidade' => 1,
                'parcela_prazo' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => '30/60/90',
                'ativo' => true,
                'parcela_quantidade' => 3,
                'parcela_prazo' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'A VISTA ANTIGO',
                'ativo' => false,
                'parcela_quantidade' => 1,
                'parcela_prazo' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/planos-pagamento?nome=vista&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'A VISTA');
    }

    public function test_show_returns_plano_pagamento(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'nome' => '30/60',
            'ativo' => true,
            'parcela_quantidade' => 2,
            'parcela_prazo' => 30,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/comercial/tabela-de-apoio/planos-pagamento/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', '30/60');
    }

    public function test_show_returns_404_for_nonexistent_plano_pagamento(): void
    {
        $response = $this->getJson('/api/comercial/tabela-de-apoio/planos-pagamento/' . Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_plano_pagamento_with_implicit_ativo_true(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/planos-pagamento', [
            'nome' => '  30/60/90  ',
            'parcela_quantidade' => 3,
            'parcela_prazo' => 30,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', '30/60/90')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.parcela_quantidade', 3)
            ->assertJsonPath('data.parcela_prazo', 30);

        $this->assertDatabaseHas('comercial.plano_pagamento', [
            'nome' => '30/60/90',
            'ativo' => true,
            'parcela_quantidade' => 3,
            'parcela_prazo' => 30,
        ]);
    }

    public function test_store_returns_422_for_invalid_parcela_quantidade(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/planos-pagamento', [
            'nome' => 'A VISTA',
            'parcela_quantidade' => 0,
            'parcela_prazo' => 30,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['parcela_quantidade']);
    }

    public function test_store_returns_422_for_invalid_parcela_prazo(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/planos-pagamento', [
            'nome' => 'A VISTA',
            'parcela_quantidade' => 1,
            'parcela_prazo' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['parcela_prazo']);
    }

    public function test_store_returns_422_for_duplicate_nome_globally(): void
    {
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => '30/60',
            'ativo' => true,
            'parcela_quantidade' => 2,
            'parcela_prazo' => 30,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/planos-pagamento', [
            'nome' => '30/60',
            'parcela_quantidade' => 2,
            'parcela_prazo' => 30,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Já existe um plano de pagamento com este nome.');
    }

    public function test_update_updates_plano_pagamento(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'nome' => 'ANTIGO',
            'ativo' => true,
            'parcela_quantidade' => 2,
            'parcela_prazo' => 15,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/tabela-de-apoio/planos-pagamento/{$uuid}", [
            'nome' => '  30/60/90  ',
            'ativo' => false,
            'parcela_quantidade' => 3,
            'parcela_prazo' => 30,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', '30/60/90')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.parcela_quantidade', 3)
            ->assertJsonPath('data.parcela_prazo', 30);

        $this->assertDatabaseHas('comercial.plano_pagamento', [
            'uuid' => $uuid,
            'nome' => '30/60/90',
            'ativo' => false,
            'parcela_quantidade' => 3,
            'parcela_prazo' => 30,
        ]);
    }

    public function test_destroy_soft_deletes_plano_pagamento(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.plano_pagamento')->insert([
            'uuid' => $uuid,
            'nome' => 'PLANO REMOVIVEL',
            'ativo' => true,
            'parcela_quantidade' => 4,
            'parcela_prazo' => 30,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/comercial/tabela-de-apoio/planos-pagamento/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.plano_pagamento', ['uuid' => $uuid]);
    }
}
