<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use App\Http\Middleware\CheckPermissao;
use App\Http\Middleware\RequireAuthContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserContextActiveScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
        $this->withoutMiddleware([
            CheckPermissao::class,
            RequireAuthContext::class,
        ]);
    }

    public function test_index_filters_users_by_empresarial_scope_for_non_super_admin(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $mesmoEscopo = $this->createUser('mesmo@example.com', '52998224725');
        $mesmoEscopo->gruposEmpresariais()->sync([$grupoA->uuid]);

        $foraEscopo = $this->createUser('fora@example.com', '39053344705');
        $foraEscopo->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson('/api/usuarios');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['uuid' => $actor->uuid])
            ->assertJsonFragment(['uuid' => $mesmoEscopo->uuid])
            ->assertJsonMissing(['uuid' => $foraEscopo->uuid]);
    }

    public function test_index_returns_all_users_for_super_admin(): void
    {
        $actor = $this->createUser('super@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 5, 'ADMIN');

        $this->createUser('um@example.com', '52998224725');
        $this->createUser('dois@example.com', '39053344705');

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson('/api/usuarios');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['uuid' => $actor->uuid]);
    }

    public function test_store_accepts_business_group_inside_actor_scope(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/usuarios', [
                'cpf' => '52998224725',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'novo@example.com',
                'nome' => 'Novo Usuário',
                'ativo' => true,
                'usuario_empresarial_grupo' => [$grupoA->uuid],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('usuario_empresarial_grupo.0', $grupoA->uuid);

        $this->assertDatabaseHas('autorizacao.usuario_empresarial_grupo', [
            'usuario_uuid' => $response->json('uuid'),
            'grupo_empresarial_uuid' => $grupoA->uuid,
        ]);
    }

    public function test_store_rejects_business_group_outside_actor_scope(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);
        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->postJson('/api/usuarios', [
                'cpf' => '52998224725',
                'password' => 'Senha@123',
                'password_confirmation' => 'Senha@123',
                'email' => 'fora@example.com',
                'nome' => 'Fora Escopo',
                'ativo' => true,
                'usuario_empresarial_grupo' => [$grupoB->uuid],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_empresarial_grupo.0']);
    }

    public function test_show_returns_404_for_user_outside_actor_scope(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);
        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $user = $this->createUser('fora@example.com', '39053344705');
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(404);
    }

    public function test_update_returns_404_for_user_outside_actor_scope(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);
        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $user = $this->createUser('fora@example.com', '39053344705');
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->patchJson("/api/usuarios/{$user->uuid}", [
                'nome' => 'Nao Pode',
            ]);

        $response->assertStatus(404);
    }

    public function test_update_password_returns_404_for_user_outside_actor_scope(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);
        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $user = $this->createUser('fora@example.com', '39053344705');
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->putJson("/api/usuarios/{$user->uuid}/senha", [
                'password' => 'NovaSenha@123',
                'password_confirmation' => 'NovaSenha@123',
            ]);

        $response->assertStatus(404);
    }

    public function test_destroy_returns_404_for_user_outside_actor_scope(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);
        $actor->gruposEmpresariais()->sync([$grupoA->uuid]);

        $user = $this->createUser('fora@example.com', '39053344705');
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->deleteJson("/api/usuarios/{$user->uuid}");

        $response->assertStatus(404);
    }

    public function test_index_hides_users_above_actor_hierarchy(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);

        $actor->gruposEmpresariais()->sync([$grupo->uuid]);

        $superAdmin = $this->createUser('super@example.com', '52998224725');
        $this->attachPermissionLevel($superAdmin, 5, 'SUPER ADMIN');
        $superAdmin->gruposEmpresariais()->sync([$grupo->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson('/api/usuarios');

        $response->assertOk()
            ->assertJsonMissing(['uuid' => $superAdmin->uuid]);
    }

    public function test_show_returns_404_for_user_above_actor_hierarchy(): void
    {
        $actor = $this->createUser('actor@example.com', '11144477735');
        $this->attachPermissionLevel($actor, 2, 'GESTOR OPERACIONAL');
        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);

        $actor->gruposEmpresariais()->sync([$grupo->uuid]);

        $superAdmin = $this->createUser('super@example.com', '52998224725');
        $this->attachPermissionLevel($superAdmin, 5, 'SUPER ADMIN');
        $superAdmin->gruposEmpresariais()->sync([$grupo->uuid]);

        $response = $this->actingAs($actor, 'sanctum')
            ->getJson("/api/usuarios/{$superAdmin->uuid}");

        $response->assertStatus(404);
    }

    private function createUser(string $email, string $cpf): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => $cpf,
            'senha' => Hash::make('Senha@123'),
            'email' => $email,
            'nome' => 'Usuario',
            'status' => true,
        ]);
    }

    private function attachPermissionLevel(User $user, int $nivelAcesso, string $nome = 'GRUPO PERMISSAO'): PermissaoGrupo
    {
        $grupo = PermissaoGrupo::create([
            'grupo_nome' => $nome.' '.Str::upper(Str::random(6)),
            'nivel_acesso' => $nivelAcesso,
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $grupo->uuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $grupo;
    }
}
