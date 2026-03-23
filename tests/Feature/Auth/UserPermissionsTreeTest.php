<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\Permissao;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserPermissionsTreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withMiddleware();
    }

    public function test_user_permissions_endpoint_returns_tree_with_denied_flags(): void
    {
        $admin = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '22288777061',
            'senha' => Hash::make('Senha@123'),
            'email' => 'user@example.com',
            'nome' => 'Usuario',
            'status' => true,
        ]);

        $grupo = PermissaoGrupo::create([
            'grupo_nome' => 'OPERACIONAL',
        ]);

        $allowedPermission = Permissao::create([
            'base' => 'CONFIGURACAO/USUARIOS',
            'metodo' => 'POST',
            'campo' => null,
        ]);

        $deniedInGroupPermission = Permissao::create([
            'base' => 'CONFIGURACAO/USUARIOS',
            'metodo' => 'GET',
            'campo' => null,
        ]);

        $deniedOnlyPermission = Permissao::create([
            'base' => 'CRM/EMPRESAS',
            'metodo' => 'DELETE',
            'campo' => null,
        ]);

        $grupo->permissoes()->sync([
            $allowedPermission->uuid,
            $deniedInGroupPermission->uuid,
        ]);

        $user->gruposPermissao()->sync([$grupo->uuid]);
        $user->permissoesNegadas()->sync([
            $deniedInGroupPermission->uuid,
            $deniedOnlyPermission->uuid,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/{$user->uuid}/permissoes");

        $response->assertStatus(200)
            ->assertJsonPath('meta.total_permissions', 3)
            ->assertJsonPath('meta.total_denied_permissions', 2)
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
                'method' => 'post',
                'uuid' => $allowedPermission->uuid,
                'negada' => false,
            ])
            ->assertJsonFragment([
                'method' => 'get',
                'uuid' => $deniedInGroupPermission->uuid,
                'negada' => true,
            ])
            ->assertJsonFragment([
                'method' => 'delete',
                'uuid' => $deniedOnlyPermission->uuid,
                'negada' => true,
            ]);
    }
}
