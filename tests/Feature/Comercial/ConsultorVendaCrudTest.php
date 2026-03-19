<?php

namespace Tests\Feature\Comercial;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConsultorVendaCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ANA SILVA',
                'ativo' => true,
                'telefone' => '(65) 99999-0001',
                'email' => 'ana.silva@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'BRUNO LIMA',
                'ativo' => false,
                'telefone' => '(65) 99999-0002',
                'email' => 'bruno.lima@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/consultores-venda');

        $response->assertOk()
            ->assertJsonStructure(['data', 'meta', 'links'])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonCount(2, 'data');
    }

    public function test_index_filters_by_nome_email_and_ativo(): void
    {
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ANA SILVA',
                'ativo' => true,
                'telefone' => '(65) 99999-0001',
                'email' => 'ana.silva@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'ANA LIMA',
                'ativo' => false,
                'telefone' => '(65) 99999-0002',
                'email' => 'ana.lima@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => (string) Str::uuid(),
                'nome' => 'CARLA SOUZA',
                'ativo' => true,
                'telefone' => '(65) 99999-0003',
                'email' => 'carla@example.com',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/comercial/tabela-de-apoio/consultores-venda?nome=ana&email=ana.silva&ativo=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'ANA SILVA');
    }

    public function test_show_returns_consultor_venda(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            'uuid' => $uuid,
            'nome' => 'CONSULTOR TESTE',
            'ativo' => true,
            'telefone' => '(65) 99999-1111',
            'email' => 'consultor@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/comercial/tabela-de-apoio/consultores-venda/{$uuid}");

        $response->assertOk()
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.nome', 'CONSULTOR TESTE');
    }

    public function test_show_returns_404_for_nonexistent_consultor_venda(): void
    {
        $response = $this->getJson('/api/comercial/tabela-de-apoio/consultores-venda/' . Str::uuid());

        $response->assertNotFound();
    }

    public function test_store_creates_consultor_venda_with_implicit_ativo_true(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/consultores-venda', [
            'nome' => '  Ana Silva  ',
            'telefone' => ' (65) 99999-0001 ',
            'email' => ' ANA.SILVA@EXAMPLE.COM ',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nome', 'ANA SILVA')
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.telefone', '(65) 99999-0001')
            ->assertJsonPath('data.email', 'ana.silva@example.com');

        $this->assertDatabaseHas('comercial.consultor_venda', [
            'nome' => 'ANA SILVA',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'ana.silva@example.com',
        ]);
    }

    public function test_store_allows_null_telefone_and_email(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/consultores-venda', [
            'nome' => 'SEM CONTATO',
            'telefone' => '',
            'email' => '',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.telefone', null)
            ->assertJsonPath('data.email', null);
    }

    public function test_store_returns_422_for_invalid_email(): void
    {
        $response = $this->postJson('/api/comercial/tabela-de-apoio/consultores-venda', [
            'nome' => 'EMAIL INVALIDO',
            'email' => 'email-invalido',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_store_returns_422_for_duplicate_nome_globally(): void
    {
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            'uuid' => (string) Str::uuid(),
            'nome' => 'ANA SILVA',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'ana.silva@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->postJson('/api/comercial/tabela-de-apoio/consultores-venda', [
            'nome' => 'ana silva',
            'telefone' => '(65) 99999-2222',
            'email' => 'outra@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Já existe um consultor de venda com este nome.');
    }

    public function test_update_updates_consultor_venda(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            'uuid' => $uuid,
            'nome' => 'ANTIGO',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'antigo@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->putJson("/api/comercial/tabela-de-apoio/consultores-venda/{$uuid}", [
            'nome' => '  Novo Consultor  ',
            'ativo' => false,
            'telefone' => ' (65) 99999-9999 ',
            'email' => ' NOVO@EXAMPLE.COM ',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nome', 'NOVO CONSULTOR')
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.telefone', '(65) 99999-9999')
            ->assertJsonPath('data.email', 'novo@example.com');

        $this->assertDatabaseHas('comercial.consultor_venda', [
            'uuid' => $uuid,
            'nome' => 'NOVO CONSULTOR',
            'ativo' => false,
            'telefone' => '(65) 99999-9999',
            'email' => 'novo@example.com',
        ]);
    }

    public function test_destroy_soft_deletes_consultor_venda(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.consultor_venda')->insert([
            'uuid' => $uuid,
            'nome' => 'CONSULTOR REMOVIVEL',
            'ativo' => true,
            'telefone' => '(65) 99999-0001',
            'email' => 'removivel@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/comercial/tabela-de-apoio/consultores-venda/{$uuid}");

        $response->assertNoContent();

        $this->assertSoftDeleted('comercial.consultor_venda', ['uuid' => $uuid]);
    }
}
