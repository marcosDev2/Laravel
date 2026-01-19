<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PessoaCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('pessoa.pessoa')->insert([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('pessoa.pessoa')->insert([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '98765432101',
            'pf_pj' => 'PF',
            'nome' => 'Maria Santos',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson('/api/pessoas');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_list_empresas_returns_expected_structure(): void
    {
        $now = now();
        $empresas = [
            ['pessoa_uuid' => 'f0d3183a-813b-4567-a5bb-a1e7ced95194', 'empresa_uuid' => '11111111-1111-1111-1111-111111111111', 'name' => 'Empresa Teste'],
            ['pessoa_uuid' => '7d3105e1-1f67-4e6e-93b5-f3397469a1b5', 'empresa_uuid' => '22222222-2222-2222-2222-222222222222', 'name' => 'Empresa Teste 2'],
            ['pessoa_uuid' => '9983ce66-626a-4540-8580-5ce823a3f5b0', 'empresa_uuid' => '33333333-3333-3333-3333-333333333333', 'name' => 'Empresa Teste 3'],
            ['pessoa_uuid' => 'a887c09f-3f61-4577-ba26-835f37b09cbd', 'empresa_uuid' => '44444444-4444-4444-4444-444444444444', 'name' => 'Empresa Teste 4'],
            ['pessoa_uuid' => '58c298fd-f060-4a7c-bf32-6eaf24c58431', 'empresa_uuid' => '55555555-5555-5555-5555-555555555555', 'name' => 'Empresa Teste 5'],
        ];

        foreach ($empresas as $index => $empresa) {
            $pessoaId = DB::table('pessoa.pessoa')->insertGetId([
                'uuid' => $empresa['pessoa_uuid'],
            'cpf_cnpj' => sprintf('12.345.678/%04d-%02d', $index + 1, $index + 1),
                'pf_pj' => 'PJ',
                'nome' => $empresa['name'],
                'cliente' => false,
                'fornecedor' => false,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('pessoa.empresa')->insert([
                'uuid' => $empresa['empresa_uuid'],
                'pessoa_id' => $pessoaId,
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $response = $this->getJson('/api/pessoas/empresa?limit=5');
        $response->assertStatus(200)->assertJson(['data' => array_map(fn($empresa) => [
            'uuid' => $empresa['empresa_uuid'],
            'name' => $empresa['name'],
        ], $empresas)]);

        $pluralResponse = $this->getJson('/api/pessoas/empresas?limit=5');
        $pluralResponse->assertStatus(200)->assertJson(['data' => array_map(fn($empresa) => [
            'uuid' => $empresa['empresa_uuid'],
            'name' => $empresa['name'],
        ], $empresas)]);
    }

    public function test_show_returns_pessoa(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/pessoas/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'João da Silva']);
    }

    public function test_store_creates_pessoa_fisica(): void
    {
        $payload = [
            'cpf_cnpj' => '11122233344',
            'pf_pj' => 'PF',
            'nome' => 'Pedro Alves',
            'cliente' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', ['nome' => 'Pedro Alves', 'cpf_cnpj' => '11122233344']);
    }

    public function test_store_creates_pessoa_juridica(): void
    {
        $payload = [
            'cpf_cnpj' => '11222333000144',
            'pf_pj' => 'PJ',
            'nome' => 'Nova Empresa LTDA',
            'fornecedor' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', ['nome' => 'Nova Empresa LTDA', 'pf_pj' => 'PJ']);
    }

    public function test_update_updates_pessoa(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'Nome Antigo',
            'cliente' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'Nome Atualizado',
            'cliente' => true,
            'fornecedor' => true,
            'ativo' => true,
        ];

        $response = $this->putJson("/api/pessoas/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('pessoa.pessoa', ['nome' => 'Nome Atualizado', 'fornecedor' => true]);
    }

    public function test_destroy_soft_deletes_pessoa(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '99988877766',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Para Remover',
            'cliente' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/pessoas/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('pessoa.pessoa', ['uuid' => $uuid]);
    }

    public function test_index_filter_by_tipo_cliente(): void
    {
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            [
                'uuid' => Str::uuid(),
                'cpf_cnpj' => '12345678901',
                'pf_pj' => 'PF',
                'nome' => 'Cliente 1',
                'cliente' => true,
                'fornecedor' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => Str::uuid(),
                'cpf_cnpj' => '98765432100',
                'pf_pj' => 'PF',
                'nome' => 'Fornecedor 1',
                'cliente' => false,
                'fornecedor' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/pessoas?tipo=cliente');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'Cliente 1']);
    }

    public function test_index_filter_by_tipo_fornecedor(): void
    {
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            [
                'uuid' => Str::uuid(),
                'cpf_cnpj' => '12345678901',
                'pf_pj' => 'PF',
                'nome' => 'Cliente 1',
                'cliente' => true,
                'fornecedor' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => Str::uuid(),
                'cpf_cnpj' => '98765432100',
                'pf_pj' => 'PF',
                'nome' => 'Fornecedor 1',
                'cliente' => false,
                'fornecedor' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/pessoas?tipo=fornecedor');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'Fornecedor 1']);
    }

    public function test_index_search_by_nome(): void
    {
        $now = now();

        DB::table('pessoa.pessoa')->insert([
            [
                'uuid' => Str::uuid(),
                'cpf_cnpj' => '12345678901',
                'pf_pj' => 'PF',
                'nome' => 'João da Silva',
                'cliente' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => Str::uuid(),
                'cpf_cnpj' => '98765432100',
                'pf_pj' => 'PF',
                'nome' => 'Maria Santos',
                'cliente' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $response = $this->getJson('/api/pessoas?q=João');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'João da Silva']);
    }

    public function test_store_pessoa_with_grupo_empresarial(): void
    {
        $now = now();
        $grupoUuid = (string) Str::uuid();

        $grupoId = DB::table('pessoa.grupo_empresarial')->insertGetId([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo XYZ',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '11222333000155',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa do Grupo',
            'cliente' => true,
            'grupo_empresarial_id' => $grupoId,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Empresa do Grupo',
            'grupo_empresarial_id' => $grupoId,
        ]);
    }

    public function test_store_pessoa_with_classificacao(): void
    {
        $now = now();
        $classificacaoUuid = (string) Str::uuid();

        $classificacaoId = DB::table('pessoa.classificacao')->insertGetId([
            'uuid' => $classificacaoUuid,
            'nome' => 'Classificação A',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '11222333000166',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Classificada',
            'cliente' => true,
            'classificacao_id' => $classificacaoId,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Empresa Classificada',
            'classificacao_id' => $classificacaoId,
        ]);
    }

    public function test_store_pessoa_with_regiao(): void
    {
        $now = now();
        $regiaoUuid = (string) Str::uuid();

        $regiaoId = DB::table('pessoa.regiao')->insertGetId([
            'uuid' => $regiaoUuid,
            'nome' => 'Sudeste',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '11222333000177',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Regional',
            'cliente' => true,
            'regiao_id' => $regiaoId,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Empresa Regional',
            'regiao_id' => $regiaoId,
        ]);
    }

    public function test_store_pessoa_internacional(): void
    {
        $payload = [
            'internacional' => true,
            'ruc' => '12345678901234',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Internacional',
            'fornecedor' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Empresa Internacional',
            'internacional' => true,
            'ruc' => '12345678901234',
        ]);
    }

    public function test_store_pessoa_transportadora(): void
    {
        $payload = [
            'cpf_cnpj' => '55666777000188',
            'pf_pj' => 'PJ',
            'nome' => 'Transportadora Rápida',
            'transportadora' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Transportadora Rápida',
            'transportadora' => true,
        ]);
    }

    public function test_store_pessoa_motorista(): void
    {
        $payload = [
            'cpf_cnpj' => '99988877755',
            'pf_pj' => 'PF',
            'nome' => 'Carlos Motorista',
            'motorista' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Carlos Motorista',
            'motorista' => true,
        ]);
    }

    public function test_store_pessoa_posto(): void
    {
        $payload = [
            'cpf_cnpj' => '11222333000199',
            'pf_pj' => 'PJ',
            'nome' => 'Posto Combustível',
            'posto' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pessoa.pessoa', [
            'nome' => 'Posto Combustível',
            'posto' => true,
        ]);
    }
}
