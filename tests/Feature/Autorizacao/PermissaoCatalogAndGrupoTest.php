<?php

namespace Tests\Feature\Autorizacao;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function test_permissions_tree_hides_mobile_self_service_permissions_from_catalog(): void
    {
        $hiddenUuid = $this->createPermissao('MOBILE-REGISTER-INIT/DOCUMENTOS-REQUERIDOS', 'GET');
        $visibleUuid = $this->createPermissao('MOBILE-REGISTER-INIT/USUARIOS', 'GET');

        $response = $this->getJson('/api/autorizacao/permissoes?view=tree');

        $response->assertStatus(200)
            ->assertJsonMissing([
                'uuid' => $hiddenUuid,
            ])
            ->assertJsonFragment([
                'uuid' => $visibleUuid,
            ])
            ->assertJsonFragment([
                'resource' => 'mobile-register-init/usuarios',
            ]);
    }

    public function test_store_group_requires_permission_ids(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', [
                'grupo_nome' => 'Administrador',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['permissao_ids']);
    }

    public function test_store_group_accepts_nome_and_creates_links_with_permissions(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $permissionTwo = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'POST');

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', [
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

    public function test_store_group_accepts_nivel_acesso_and_persists_it(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', [
                'grupo_nome' => 'Grupo Hierarquia',
                'nivel_acesso' => 3,
                'permissao_ids' => [$permissionOne],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('nivel_acesso', 3);

        $groupUuid = (string) $response->json('uuid');

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
            'nivel_acesso' => 3,
        ]);
    }

    public function test_update_group_can_change_nivel_acesso(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $groupUuid = $this->createGrupoWithPermissoes('Grupo Atualizavel', [$permissionOne], 1);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/autorizacao/grupos-permissoes/{$groupUuid}", [
                'nivel_acesso' => 3,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('nivel_acesso', 3);

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
            'nivel_acesso' => 3,
        ]);
    }

    public function test_delete_group_allows_super_admin_group(): void
    {
        $admin = $this->createSuperAdmin();
        $groupUuid = $this->createGrupoWithPermissoes('SUPER ADMIN', [], 3);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/autorizacao/grupos-permissoes/{$groupUuid}");

        $response->assertOk();

        $this->assertSoftDeleted('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
        ]);
    }

    public function test_store_group_allows_reusing_name_after_soft_delete(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $payload = [
            'grupo_nome' => 'Grupo Reutilizavel',
            'permissao_ids' => [$permissionOne],
        ];

        $first = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', $payload);

        $first->assertCreated();

        $groupUuid = (string) $first->json('uuid');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/autorizacao/grupos-permissoes/{$groupUuid}")
            ->assertOk();

        $second = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', $payload);

        $second->assertCreated();
    }

    public function test_super_admin_cannot_delete_root_admin_group(): void
    {
        $admin = $this->createSuperAdmin();
        $groupUuid = $this->createGrupoWithPermissoes('ROOT ADMIN', [], 4);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/autorizacao/grupos-permissoes/{$groupUuid}");

        $response->assertNotFound();

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
            'deleted_at' => null,
        ]);
    }

    public function test_store_group_rejects_nivel_acesso_above_actor_level(): void
    {
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $admin = $this->createUserWithPermissionGroupLevel(2);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', [
                'grupo_nome' => 'Grupo Restrito',
                'nivel_acesso' => 3,
                'permissao_ids' => [$permissionOne],
            ]);

        $response->assertForbidden();
    }

    public function test_store_group_accepts_tipo_pessoa_permitido_uuid(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $tipoUuid = $this->tipoPessoaPermitidoUuid('empresa');

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', [
                'grupo_nome' => 'Grupo Empresa',
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
                'permissao_ids' => [$permissionOne],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('tipo_pessoa_permitido_uuid', $tipoUuid);

        $groupUuid = (string) $response->json('uuid');

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
        ]);
    }

    public function test_store_group_rejects_inactive_tipo_pessoa_permitido_uuid(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $tipoUuid = $this->tipoPessoaPermitidoUuid('posto');

        DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('uuid', $tipoUuid)
            ->update([
                'ativo' => false,
                'updated_at' => now(),
            ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes', [
                'grupo_nome' => 'Grupo Posto',
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
                'permissao_ids' => [$permissionOne],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tipo_pessoa_permitido_uuid']);
    }

    public function test_update_group_can_change_tipo_pessoa_permitido_uuid(): void
    {
        $admin = $this->createSuperAdmin();
        $permissionOne = $this->createPermissao('CONFIGURACAO/GRUPOS-PERMISSAO', 'GET');
        $tipoUuid = $this->tipoPessoaPermitidoUuid('transportadora');
        $groupUuid = $this->createGrupoWithPermissoes('Grupo Atualizavel', [$permissionOne], 1);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/autorizacao/grupos-permissoes/{$groupUuid}", [
                'tipo_pessoa_permitido_uuid' => $tipoUuid,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('tipo_pessoa_permitido_uuid', $tipoUuid);

        $this->assertDatabaseHas('autorizacao.permissao_grupo', [
            'uuid' => $groupUuid,
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
        ]);
    }

    public function test_preview_permissions_from_selected_groups_returns_consolidated_tree(): void
    {
        $admin = $this->createSuperAdmin();
        $firstGet = $this->createPermissao('CONFIGURACAO/USUARIOS', 'GET');
        $firstPost = $this->createPermissao('CONFIGURACAO/USUARIOS', 'POST');
        $secondGet = $this->createPermissao('CRM/PESSOAS', 'GET');

        $groupOne = $this->createGrupoWithPermissoes('Grupo 1', [$firstGet, $firstPost]);
        $groupTwo = $this->createGrupoWithPermissoes('Grupo 2', [$firstPost, $secondGet]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/autorizacao/grupos-permissoes/permissoes-preview', [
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

    private function createGrupoWithPermissoes(string $nome, array $permissaoIds, int $nivelAcesso = 1): string
    {
        $groupUuid = (string) Str::uuid();

        DB::table('autorizacao.permissao_grupo')->insert([
            'uuid' => $groupUuid,
            'grupo_nome' => $nome,
            'nivel_acesso' => $nivelAcesso,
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

    private function createUserWithPermissionGroupLevel(int $nivelAcesso): User
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => (string) random_int(10000000000, 99999999999),
            'senha' => Hash::make('Senha@123'),
            'email' => sprintf('user.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'Usuário Teste',
            'status' => true,
        ]);

        $groupUuid = (string) Str::uuid();

        DB::table('autorizacao.permissao_grupo')->insert([
            'uuid' => $groupUuid,
            'grupo_nome' => 'GRUPO CONTROLE',
            'nivel_acesso' => $nivelAcesso,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $groupUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function createSuperAdmin(): User
    {
        $user = $this->createUserWithPermissionGroupLevel(3);

        return $user;
    }

    private function tipoPessoaPermitidoUuid(string $tipo): string
    {
        return (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', $tipo)
            ->value('uuid');
    }
}
