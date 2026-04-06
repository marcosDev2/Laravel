<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware();
    }

    public function test_denies_when_permission_exists_but_user_has_no_group_with_it(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('USUARIOS', 'GET');

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    public function test_allows_when_user_group_has_route_permission(): void
    {
        $user = $this->createUser();
        $permissionUuid = $this->createRoutePermission('USUARIOS', 'GET');
        $groupUuid = $this->createPermissionGroup('GESTOR');

        DB::table('autorizacao.permissao_grupo_permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionUuid,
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

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta', 'links']);
    }

    public function test_denies_when_permission_is_explicitly_negated_for_user(): void
    {
        $user = $this->createUser();
        $permissionUuid = $this->createRoutePermission('USUARIOS', 'GET');
        $groupUuid = $this->createPermissionGroup('OPERADOR');

        DB::table('autorizacao.permissao_grupo_permissao')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_uuid' => $groupUuid,
            'permissao_uuid' => $permissionUuid,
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

        DB::table('autorizacao.usuario_permissao_negada')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'permissao_uuid' => $permissionUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    public function test_allows_when_route_has_no_registered_permission(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios');

        $response->assertStatus(200);
    }

    public function test_empresarial_routes_reuse_usuarios_permission_base(): void
    {
        $user = $this->createUser();
        $this->createRoutePermission('USUARIOS', 'GET');

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/usuarios/empresarial');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Você não tem permissão para acessar este recurso.',
                'base' => 'USUARIOS',
                'metodo' => 'GET',
            ]);
    }

    private function createUser(): User
    {
        $uuid = (string) Str::uuid();

        DB::table('auth.usuario')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => null,
            'cpf' => (string) random_int(10000000000, 99999999999),
            'senha' => Hash::make('Senha@123'),
            'email' => sprintf('user.%s@example.com', Str::lower(Str::random(8))),
            'nome' => 'Usuario Teste',
            'ativo' => true,
        ]);

        return User::where('uuid', $uuid)->firstOrFail();
    }

    private function createRoutePermission(string $base, string $metodo): string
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

    private function createPermissionGroup(string $nome): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.permissao_grupo')->insert([
            'uuid' => $uuid,
            'grupo_nome' => $nome,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $uuid;
    }
}
