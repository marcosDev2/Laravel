<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PessoaCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.pessoa')->insert([
            'uuid' => Str::uuid(),
            'cpf_cnpj' => '98765432101',
            'pf_pj' => 'PF',
            'nome' => 'Maria Santos',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson('/api/shared/pessoas');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_crm_index_returns_emails_and_telefones(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.telefone')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $uuid,
            'tipo' => 'Comercial',
            'telefone' => '65999990000',
            'principal' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.email')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $uuid,
            'tipo' => 'Comercial',
            'email' => 'joao@example.com',
            'principal' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson('/api/crm/pessoas');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.uuid', $uuid)
            ->assertJsonPath('data.0.telefones.0.telefone', '65999990000')
            ->assertJsonPath('data.0.emails.0.email', 'joao@example.com');
    }

    public function test_shared_index_returns_razao_social_for_pessoa_juridica(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'fornecedor' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.juridica')->insert([
            'pessoa_uuid' => $uuid,
            'uuid' => (string) Str::uuid(),
            'nome_fantasia' => 'ABC Transportes',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson('/api/shared/pessoas');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.uuid', $uuid)
            ->assertJsonPath('data.0.razao_social', 'Empresa ABC Ltda')
            ->assertJsonPath('data.0.nome_fantasia', 'ABC Transportes');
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
            DB::table('crm.pessoa')->insert([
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

            DB::table('crm.empresa')->insert([
                'uuid' => $empresa['empresa_uuid'],
                'pessoa_uuid' => $empresa['pessoa_uuid'],
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $response = $this->getJson('/api/crm/pessoas/empresa?limit=5');
        $response->assertStatus(200)->assertJson(['data' => array_map(fn ($empresa) => [
            'uuid' => $empresa['empresa_uuid'],
            'name' => $empresa['name'],
        ], $empresas)]);
    }

    public function test_show_returns_pessoa(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/shared/pessoas/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'João da Silva']);
    }

    public function test_crm_show_returns_emails_and_telefones(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João da Silva',
            'cliente' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.telefone')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $uuid,
            'tipo' => 'Comercial',
            'telefone' => '65999990000',
            'principal' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.email')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $uuid,
            'tipo' => 'Comercial',
            'email' => 'joao@example.com',
            'principal' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/crm/pessoas/{$uuid}");

        $response->assertStatus(200)
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.telefones.0.telefone', '65999990000')
            ->assertJsonPath('data.emails.0.email', 'joao@example.com');
    }

    public function test_crm_show_returns_razao_social_for_pessoa_juridica(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '22345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Transportadora Brasil Ltda',
            'transportadora' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.juridica')->insert([
            'pessoa_uuid' => $uuid,
            'uuid' => (string) Str::uuid(),
            'nome_fantasia' => 'Trans Brasil',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/crm/pessoas/{$uuid}");

        $response->assertStatus(200)
            ->assertJsonPath('data.uuid', $uuid)
            ->assertJsonPath('data.razao_social', 'Transportadora Brasil Ltda')
            ->assertJsonPath('data.nome_fantasia', 'Trans Brasil');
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

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', ['nome' => 'PEDRO ALVES', 'cpf_cnpj' => '11122233344']);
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

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', ['nome' => 'NOVA EMPRESA LTDA', 'pf_pj' => 'PJ']);
    }

    public function test_update_updates_pessoa(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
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

        $response = $this->putJson("/api/crm/pessoas/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('crm.pessoa', ['nome' => 'NOME ATUALIZADO', 'fornecedor' => true]);
    }

    public function test_destroy_soft_deletes_pessoa(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => '99988877766',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Para Remover',
            'cliente' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/crm/pessoas/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('crm.pessoa', ['uuid' => $uuid]);
    }

    public function test_index_filter_by_tipo_cliente(): void
    {
        $now = now();

        DB::table('crm.pessoa')->insert([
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

        $response = $this->getJson('/api/shared/pessoas?tipo=cliente');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'Cliente 1']);
    }

    public function test_index_filter_by_tipo_fornecedor(): void
    {
        $now = now();

        DB::table('crm.pessoa')->insert([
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

        $response = $this->getJson('/api/shared/pessoas?tipo=fornecedor');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'Fornecedor 1']);
    }

    public function test_index_search_by_nome(): void
    {
        $now = now();

        DB::table('crm.pessoa')->insert([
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

        $response = $this->getJson('/api/shared/pessoas?nome=João');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['nome' => 'João da Silva']);
    }

    public function test_store_pessoa_with_grupo_empresarial(): void
    {
        $now = now();
        $grupoUuid = (string) Str::uuid();

        $grupoId = DB::table('crm.grupo_empresarial')->insertGetId([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo XYZ',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '11222333000155',
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA DO GRUPO',
            'cliente' => true,
            'grupo_empresarial_uuid' => $grupoUuid,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'EMPRESA DO GRUPO',
            'grupo_empresarial_uuid' => $grupoUuid,
        ]);
    }

    public function test_store_pessoa_with_classificacao(): void
    {
        $now = now();
        $classificacaoUuid = (string) Str::uuid();

        $classificacaoId = DB::table('crm.classificacao')->insertGetId([
            'uuid' => $classificacaoUuid,
            'nome' => 'Classificação A',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '11222333000166',
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA CLASSIFICADA',
            'cliente' => true,
            'classificacao_uuid' => $classificacaoUuid,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'EMPRESA CLASSIFICADA',
            'classificacao_uuid' => $classificacaoUuid,
        ]);
    }

    public function test_store_pessoa_with_regiao(): void
    {
        $now = now();
        $regiaoUuid = (string) Str::uuid();

        $regiaoId = DB::table('crm.regiao')->insertGetId([
            'uuid' => $regiaoUuid,
            'nome' => 'Sudeste',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = [
            'cpf_cnpj' => '11222333000177',
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA REGIONAL',
            'cliente' => true,
            'regiao_uuid' => $regiaoUuid,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'EMPRESA REGIONAL',
            'regiao_uuid' => $regiaoUuid,
        ]);
    }

    public function test_store_pessoa_internacional(): void
    {
        $payload = [
            'internacional' => true,
            'ruc' => '12345678901234',
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA INTERNACIONAL',
            'fornecedor' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'EMPRESA INTERNACIONAL',
            'internacional' => true,
            'ruc' => '12345678901234',
        ]);
    }

    public function test_store_pessoa_transportadora(): void
    {
        $payload = [
            'cpf_cnpj' => '55666777000188',
            'pf_pj' => 'PJ',
            'nome' => 'TRANSPORTADORA RÁPIDA',
            'transportadora' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'TRANSPORTADORA RÁPIDA',
            'transportadora' => true,
        ]);
    }

    public function test_store_pessoa_motorista(): void
    {
        $payload = [
            'cpf_cnpj' => '99988877755',
            'pf_pj' => 'PF',
            'nome' => 'CARLOS MOTORISTA',
            'motorista' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'CARLOS MOTORISTA',
            'motorista' => true,
        ]);
    }

    public function test_store_pessoa_socio(): void
    {
        $payload = [
            'cpf_cnpj' => '99988877755',
            'pf_pj' => 'PF',
            'nome' => 'CARLOS MOTORISTA',
            'socio' => true,
            'ativo' => true,
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.pessoa', [
            'nome' => 'CARLOS MOTORISTA',
            'socio' => true,
        ]);

        $this->assertDatabaseHas('crm.socio', [
            'pessoa_uuid' => json_decode($response->getContent())->uuid,
        ]);
    }

    public function test_store_pessoa_juridica_with_vinculos_socios(): void
    {
        // Criar pessoa que será sócia
        $socioResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678901',
            'pf_pj' => 'PF',
            'nome' => 'João Sócio',
            'socio' => true,
            'ativo' => true,
        ]);

        $socioUuid = $socioResponse->json('uuid');

        // Criar qualificação de sócio
        $qualificacaoResponse = $this->postJson('/api/crm/qualificacao-socios', [
            'codigo' => '49',
            'descricao' => 'Sócio-Administrador',
        ]);

        $qualificacaoUuid = $qualificacaoResponse->json('uuid');

        // Criar PJ com vínculo de sócio
        $payload = [
            'cpf_cnpj' => '12345678000199',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa com Sócios Ltda',
            'cliente' => true,
            'ativo' => true,
            'vinculos_socios' => [
                [
                    'pessoa_uuid' => $socioUuid,
                    'qualificacao_socio_uuid' => $qualificacaoUuid,
                    'cota' => 100.00,
                ],
            ],
        ];

        $response = $this->postJson('/api/crm/pessoas', $payload);

        $response->assertStatus(201);

        $pjUuid = $response->json('uuid');

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pjUuid,
            'qualificacao_socio_uuid' => $qualificacaoResponse->json('uuid'),
            'cota' => 100.00,
        ]);
    }

    public function test_vincular_socio_to_pessoa_juridica(): void
    {
        // Criar PJ
        $pjResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678000188',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa ABC Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $pjUuid = $pjResponse->json('uuid');

        // Criar pessoa sócia
        $socioResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678902',
            'pf_pj' => 'PF',
            'nome' => 'Maria Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        $socioUuid = $socioResponse->json('uuid');

        // Vincular sócio à PJ
        $vinculoResponse = $this->postJson("/api/crm/pessoas/{$pjUuid}/socios", [
            'pessoa_uuid' => $socioUuid,
            'cota' => 50.00,
        ]);

        $vinculoResponse->assertStatus(201);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pjResponse->json('uuid'),
            'pessoa_socio_uuid' => $socioResponse->json('uuid'),
            'cota' => 50.00,
        ]);
    }

    public function test_vincular_socio_flags_pessoa_sem_socio(): void
    {
        // Criar PJ
        $pjResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678000999',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa Sem Sócio Prévio Ltda',
            'ativo' => true,
        ]);

        $pjUuid = $pjResponse->json('uuid');

        // Criar pessoa sem flag de sócio
        $pessoaResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '98765432100',
            'pf_pj' => 'PF',
            'nome' => 'Pessoa Para Virar Sócia',
            'ativo' => true,
        ]);

        $pessoaUuid = $pessoaResponse->json('uuid');

        $vinculoResponse = $this->postJson("/api/crm/pessoas/{$pjUuid}/socios", [
            'pessoa_uuid' => $pessoaUuid,
            'cota' => 25,
        ]);

        $vinculoResponse->assertStatus(201);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pjUuid,
            'pessoa_socio_uuid' => $pessoaUuid,
        ]);

        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $pessoaUuid,
            'socio' => true,
        ]);

        $this->assertDatabaseHas('crm.socio', [
            'pessoa_uuid' => $pessoaUuid,
        ]);
    }

    public function test_list_socios_of_pessoa_juridica(): void
    {
        // Criar PJ
        $pjResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678000177',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa XYZ Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $pjUuid = $pjResponse->json('uuid');

        // Criar pessoa sócia
        $socioResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678903',
            'pf_pj' => 'PF',
            'nome' => 'PEDRO SÓCIO',
            'socio' => true,
            'ativo' => true,
        ]);

        $socioUuid = $socioResponse->json('uuid');

        // Vincular sócio
        $this->postJson("/api/crm/pessoas/{$pjUuid}/socios", [
            'pessoa_uuid' => $socioUuid,
            'cota' => 75.00,
        ]);

        // Listar sócios
        $response = $this->getJson("/api/crm/pessoas/{$pjUuid}/socios");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.cota', 75)
            ->assertJsonPath('data.0.pessoa_socio.nome', 'PEDRO SÓCIO');
    }

    public function test_update_vinculo_socio(): void
    {
        // Criar PJ
        $pjResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678000166',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa DEF Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $pjUuid = $pjResponse->json('uuid');

        // Criar pessoa sócia
        $socioResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678904',
            'pf_pj' => 'PF',
            'nome' => 'Ana Sócia',
            'socio' => true,
            'ativo' => true,
        ]);

        $socioUuid = $socioResponse->json('uuid');

        // Vincular sócio
        $vinculoResponse = $this->postJson("/api/crm/pessoas/{$pjUuid}/socios", [
            'pessoa_uuid' => $socioUuid,
            'cota' => 50.00,
        ]);

        $vinculoUuid = $vinculoResponse->json('uuid');

        // Atualizar vínculo
        $updateResponse = $this->putJson("/api/crm/pessoas/{$pjUuid}/socios/{$vinculoUuid}", [
            'cota' => 80.00,
        ]);

        $updateResponse->assertStatus(200);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'uuid' => $vinculoUuid,
            'cota' => 80.00,
        ]);
    }

    public function test_desvincular_socio(): void
    {
        // Criar PJ
        $pjResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678000155',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa GHI Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $pjUuid = $pjResponse->json('uuid');

        // Criar pessoa sócia
        $socioResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678905',
            'pf_pj' => 'PF',
            'nome' => 'Carlos Sócio',
            'socio' => true,
            'ativo' => true,
        ]);

        $socioUuid = $socioResponse->json('uuid');

        // Vincular sócio
        $vinculoResponse = $this->postJson("/api/crm/pessoas/{$pjUuid}/socios", [
            'pessoa_uuid' => $socioUuid,
            'cota' => 100.00,
        ]);

        $vinculoUuid = $vinculoResponse->json('uuid');

        // Desvincular
        $deleteResponse = $this->deleteJson("/api/crm/pessoas/{$pjUuid}/socios/{$vinculoUuid}");

        $deleteResponse->assertStatus(204);

        $this->assertDatabaseMissing('crm.socio_vinculo', [
            'uuid' => $vinculoUuid,
        ]);
    }

    public function test_update_pessoa_juridica_with_vinculos_socios(): void
    {
        // Criar PJ
        $pjResponse = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678000144',
            'pf_pj' => 'PJ',
            'nome' => 'Empresa JKL Ltda',
            'cliente' => true,
            'ativo' => true,
        ]);

        $pjUuid = $pjResponse->json('uuid');

        // Criar pessoas sócias
        $socio1Response = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678906',
            'pf_pj' => 'PF',
            'nome' => 'Sócio 1',
            'socio' => true,
            'ativo' => true,
        ]);

        $socio2Response = $this->postJson('/api/crm/pessoas', [
            'cpf_cnpj' => '12345678907',
            'pf_pj' => 'PF',
            'nome' => 'Sócio 2',
            'socio' => true,
            'ativo' => true,
        ]);

        $socio1Uuid = $socio1Response->json('uuid');
        $socio2Uuid = $socio2Response->json('uuid');

        // Atualizar PJ com vínculos de sócios
        $updateResponse = $this->putJson("/api/crm/pessoas/{$pjUuid}", [
            'nome' => 'Empresa JKL Atualizada Ltda',
            'vinculos_socios' => [
                [
                    'pessoa_uuid' => $socio1Uuid,
                    'cota' => 60.00,
                ],
                [
                    'pessoa_uuid' => $socio2Uuid,
                    'cota' => 40.00,
                ],
            ],
        ]);

        $updateResponse->assertStatus(200);

        $pjUuid = $pjResponse->json('uuid');

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pjUuid,
            'pessoa_socio_uuid' => $socio1Response->json('uuid'),
            'cota' => 60.00,
        ]);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pjUuid,
            'pessoa_socio_uuid' => $socio2Response->json('uuid'),
            'cota' => 40.00,
        ]);
    }
}
