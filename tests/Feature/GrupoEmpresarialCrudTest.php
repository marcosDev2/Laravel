<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GrupoEmpresarialCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_list(): void
    {
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            ['uuid' => Str::uuid(), 'nome' => 'G1', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'G2', 'created_at' => $now, 'updated_at' => $now],
            ['uuid' => Str::uuid(), 'nome' => 'G3', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $response = $this->getJson('/api/crm/grupos-empresariais');

        $response->assertStatus(200)->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_show_returns_grupo_empresarial(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            'uuid' => $uuid,
            'nome' => 'Grupo X',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->getJson("/api/crm/grupos-empresariais/{$uuid}");

        $response->assertStatus(200)->assertJsonFragment(['nome' => 'Grupo X']);
    }

    public function test_store_creates_grupo_empresarial(): void
    {
        $payload = ['nome' => 'Novo Grupo', 'ativo' => true];

        $response = $this->postJson('/api/crm/grupos-empresariais', $payload);

        $response->assertStatus(201);

        $this->assertDatabaseHas('crm.grupo_empresarial', ['nome' => 'Novo Grupo']);
    }

    public function test_update_updates_grupo_empresarial(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            'uuid' => $uuid,
            'nome' => 'Antigo',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $payload = ['nome' => 'Atualizado', 'ativo' => false];

        $response = $this->putJson("/api/crm/grupos-empresariais/{$uuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('crm.grupo_empresarial', ['nome' => 'Atualizado']);
    }

    public function test_update_syncs_empresas_relations(): void
    {
        $grupoUuid = (string) Str::uuid();
        $outroGrupoUuid = (string) Str::uuid();
        $empresaMantidaUuid = (string) Str::uuid();
        $empresaRemovidaUuid = (string) Str::uuid();
        $empresaAdicionadaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            [
                'uuid' => $grupoUuid,
                'nome' => 'Grupo A',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $outroGrupoUuid,
                'nome' => 'Grupo B',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('crm.pessoa')->insert([
            [
                'uuid' => $empresaMantidaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'Empresa Mantida',
                'cpf_cnpj' => '11111111111111',
                'empresa' => true,
                'ativo' => true,
                'grupo_empresarial_uuid' => $grupoUuid,
                'internacional' => false,
                'cliente' => false,
                'fornecedor' => false,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $empresaRemovidaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'Empresa Removida',
                'cpf_cnpj' => '22222222222222',
                'empresa' => true,
                'ativo' => true,
                'grupo_empresarial_uuid' => $grupoUuid,
                'internacional' => false,
                'cliente' => false,
                'fornecedor' => false,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'uuid' => $empresaAdicionadaUuid,
                'pf_pj' => 'PJ',
                'nome' => 'Empresa Adicionada',
                'cpf_cnpj' => '33333333333333',
                'empresa' => true,
                'ativo' => true,
                'grupo_empresarial_uuid' => $outroGrupoUuid,
                'internacional' => false,
                'cliente' => false,
                'fornecedor' => false,
                'frota' => false,
                'motorista' => false,
                'transportadora' => false,
                'posto' => false,
                'prospect' => false,
                'socio' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $payload = [
            'nome' => 'Grupo A Atualizado',
            'ativo' => true,
            'empresa_uuids' => [$empresaMantidaUuid, $empresaAdicionadaUuid],
        ];

        $response = $this->putJson("/api/crm/grupos-empresariais/{$grupoUuid}", $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $empresaMantidaUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
        ]);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $empresaAdicionadaUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
        ]);
        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $empresaRemovidaUuid,
            'grupo_empresarial_uuid' => null,
        ]);
    }

    public function test_destroy_soft_deletes_grupo_empresarial(): void
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.grupo_empresarial')->insert([
            'uuid' => $uuid,
            'nome' => 'Para Remover',
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $response = $this->deleteJson("/api/crm/grupos-empresariais/{$uuid}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('crm.grupo_empresarial', ['uuid' => $uuid]);
    }
}
