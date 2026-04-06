<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmpresarialUserCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_only_users_with_shared_business_group(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $userMesmoGrupo = $this->createUser('grupo-a@example.com', '52998224725');
        $userOutroGrupo = $this->createUser('grupo-b@example.com', '39053344705');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);
        $userMesmoGrupo->gruposEmpresariais()->sync([$grupoA->uuid]);
        $userOutroGrupo->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/usuarios/empresarial');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['uuid' => $admin->uuid])
            ->assertJsonFragment(['uuid' => $userMesmoGrupo->uuid])
            ->assertJsonMissing(['uuid' => $userOutroGrupo->uuid]);
    }

    public function test_show_returns_404_for_user_outside_business_scope(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $user = $this->createUser('fora@example.com', '39053344705');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/empresarial/{$user->uuid}");

        $response->assertStatus(404);
    }

    public function test_store_creates_empresarial_user_within_authenticated_scope(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);

        $payload = [
            'cpf' => '16899535009',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'novo-empresarial@example.com',
            'nome' => 'Novo Empresarial',
            'ativo' => true,
            'usuario_empresarial_grupo' => [$grupoA->uuid],
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios/empresarial', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('usuario_empresarial_grupo.0', $grupoA->uuid);
    }

    public function test_store_rejects_business_group_outside_authenticated_scope(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);

        $payload = [
            'cpf' => '16899535009',
            'password' => 'Senha@123',
            'password_confirmation' => 'Senha@123',
            'email' => 'fora-scope@example.com',
            'nome' => 'Fora Scope',
            'ativo' => true,
            'usuario_empresarial_grupo' => [$grupoB->uuid],
        ];

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios/empresarial', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['usuario_empresarial_grupo']);
    }

    public function test_update_returns_404_for_user_outside_business_scope(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $user = $this->createUser('fora@example.com', '39053344705');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/usuarios/empresarial/{$user->uuid}", [
                'nome' => 'Nao Pode',
            ]);

        $response->assertStatus(404);
    }

    public function test_update_password_updates_user_within_scope(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $user = $this->createUser('grupo-a@example.com', '52998224725');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);
        $user->gruposEmpresariais()->sync([$grupoA->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/empresarial/{$user->uuid}/senha", [
                'password' => 'NovaSenha@123',
                'password_confirmation' => 'NovaSenha@123',
            ]);

        $response->assertStatus(200);

        $this->assertTrue(Hash::check('NovaSenha@123', $user->fresh()->senha));
    }

    public function test_destroy_returns_404_for_user_outside_business_scope(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $user = $this->createUser('fora@example.com', '39053344705');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/empresarial/{$user->uuid}");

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
}
