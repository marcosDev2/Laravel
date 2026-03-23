<?php

namespace Tests\Feature\Autorizacao;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissaoCatalogAndGrupoTest extends TestCase
{
    use RefreshDatabase;

    public function test_permissions_index_tree_returns_grouped_payload_with_uuid_actions(): void
    {
        $firstUuid = $this->createPermissao('CONFIGURACAO/USUARIOS', 'GET');
        $secondUuid = $this->createPermissao('CONFIGURACAO/USUARIOS', 'POST');
        $thirdUuid = $this->createPermissao('CRM/PESSOAS', 'GET');

        $response = $this->getJson('/api/autorizacao/permissoes?view=tree');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data.areas')
            ->assertJsonFragment([
                'key' => 'configuracao',
                'label' => 'Configuracao',
            ])
            ->assertJsonFragment([
                'resource' => 'configuracao/usuarios',
            ])
            ->assertJsonFragment([
                'method' => 'get',
                'uuid' => $firstUuid,
            ])
            ->assertJsonFragment([
                'method' => 'post',
                'uuid' => $secondUuid,
            ])
            ->assertJsonFragment([
                'method' => 'get',
                'uuid' => $thirdUuid,
            ]);
    }

    public function test_store_group_requires_permission_ids(): void
    {
        $response = $this->postJson('/api/autorizacao/grupos-permissoes', [
            'grupo_nome' => 'Administrador',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['permissao_ids']);
    }

    public function test_store_group_accepts_nome_and_creates_links_with_permissions(): void
    {
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $permissionTwo = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'POST');

        $response = $this->postJson('/api/autorizacao/grupos-permissoes', [
            'nome' => 'Administrador',
            'permissao_ids' => [$permissionOne, $permissionTwo],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('grupo_nome', 'ADMINISTRADOR')
            ->assertJsonCount(2, 'permissoes')
            ->assertJsonFragment(['uuid' => $permissionOne])
            ->assertJsonFragment(['uuid' => $permissionTwo]);

        $groupUuid = (string) $response->json('uuid');

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
            'grupo_nome' => 'ADMINISTRADOR',
        ]);

        $this->assertDatabaseHas('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionOne,
        ]);

        $this->assertDatabaseHas('autorizacao.permissao_grupo_permissao', [
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionTwo,
        ]);
    }

    public function test_preview_permissions_from_selected_groups_returns_consolidated_tree(): void
    {
        $firstGet = $this->createPermissao('CONFIGURACAO/USUARIOS', 'GET');
        $firstPost = $this->createPermissao('CONFIGURACAO/USUARIOS', 'POST');
        $secondGet = $this->createPermissao('CRM/PESSOAS', 'GET');

        $groupOne = $this->createGrupoWithPermissoes('Grupo 1', [$firstGet, $firstPost]);
        $groupTwo = $this->createGrupoWithPermissoes('Grupo 2', [$firstPost, $secondGet]);

        $response = $this->postJson('/api/autorizacao/grupos-permissoes/permissoes-preview', [
            'grupo_ids' => [$groupOne, $groupTwo],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total_permissions', 3)
            ->assertJsonPath('meta.total_areas', 2)
            ->assertJsonPath('meta.total_resources', 2)
            ->assertJsonFragment([
                'key' => 'configuracao',
                'label' => 'Configuracao',
            ])
            ->assertJsonFragment([
                'resource' => 'configuracao/usuarios',
            ])
            ->assertJsonFragment([
                'method' => 'get',
                'uuid' => $firstGet,
            ])
            ->assertJsonFragment([
                'method' => 'post',
                'uuid' => $firstPost,
            ])
            ->assertJsonFragment([
                'method' => 'get',
                'uuid' => $secondGet,
            ]);
    }

    private function createPermissao(string $base, string $metodo): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.permissao')->insert([
            'uuid' => $uuid,
            'base' => $base,
            'metodo' => $metodo,
            'campo' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createGrupoWithPermissoes(string $nome, array $permissaoIds): string
    {
        $groupUuid = (string) Str::uuid();

        DB::table('autorizacao.permissao_grupo')->insert([
            'uuid' => $groupUuid,
            'grupo_nome' => $nome,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permissaoIds as $permissaoId) {
            DB::table('autorizacao.permissao_grupo_permissao')->insert([
                'uuid' => (string) Str::uuid(),
                'grupo_uuid' => $groupUuid,
                'permissao_uuid' => $permissaoId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $groupUuid;
    }
}
