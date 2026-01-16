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
