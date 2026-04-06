<?php

namespace Tests\Feature\Auth;

use App\Models\Autorizacao\GrupoEmpresarial;
use App\Models\Autorizacao\GrupoEmpresarialGrupo;
use App\Models\Autorizacao\PessoaJuridicaNegada;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmpresarialUserEmpresaTest extends TestCase
{
    use RefreshDatabase;

    public function test_empresarial_grupo_empresas_returns_only_companies_from_selected_group(): void
    {
        $admin = $this->createUser('admin@example.com', '11144477735');
        $user = $this->createUser('user@example.com', '52998224725');
        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $outroGrupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);
        $empresaA = $this->createEmpresa('EMPRESA A', 'Fantasia A');
        $empresaB = $this->createEmpresa('EMPRESA B', 'Fantasia B');
        $empresaForaDoGrupo = $this->createEmpresa('EMPRESA FORA', 'Fantasia Fora');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaA['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaB['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaForaDoGrupo['pessoa_uuid'],
            'grupo_empresarial_uuid' => $outroGrupo->uuid,
        ]);

        $admin->gruposEmpresariais()->sync([$grupo->uuid]);
        $user->gruposEmpresariais()->sync([$grupo->uuid, $outroGrupo->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/empresarial/{$user->uuid}/empresas");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.grupo_uuid', $grupo->uuid)
            ->assertJsonPath('data.0.grupo_nome', 'GRUPO A')
            ->assertJsonCount(2, 'data.0.empresas')
            ->assertJsonPath('data.0.empresas.0.uuid', $empresaA['empresa_uuid'])
            ->assertJsonPath('data.0.empresas.0.name', 'Fantasia A')
            ->assertJsonPath('data.0.empresas.1.uuid', $empresaB['empresa_uuid'])
            ->assertJsonPath('data.0.empresas.1.name', 'Fantasia B');
    }

    public function test_empresarial_empresas_returns_404_for_user_outside_scope(): void
    {
        $admin = $this->createUser('admin2@example.com', '11144477735');
        $user = $this->createUser('user2@example.com', '39053344705');
        $grupoA = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $grupoB = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO B']);

        $admin->gruposEmpresariais()->sync([$grupoA->uuid]);
        $user->gruposEmpresariais()->sync([$grupoB->uuid]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/empresarial/{$user->uuid}/empresas");

        $response->assertStatus(404);
    }

    public function test_empresarial_empresas_respects_target_user_denied_companies(): void
    {
        $admin = $this->createUser('admin3@example.com', '11144477735');
        $user = $this->createUser('user3@example.com', '16899535009');
        $grupo = GrupoEmpresarialGrupo::create(['nome' => 'GRUPO A']);
        $empresaPermitida = $this->createEmpresa('EMPRESA OK', 'Fantasia OK');
        $empresaNegada = $this->createEmpresa('EMPRESA BLOQUEADA', 'Fantasia Bloqueada');

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaPermitida['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        GrupoEmpresarial::query()->create([
            'pessoa_uuid' => $empresaNegada['pessoa_uuid'],
            'grupo_empresarial_uuid' => $grupo->uuid,
        ]);

        $admin->gruposEmpresariais()->sync([$grupo->uuid]);
        $user->gruposEmpresariais()->sync([$grupo->uuid]);

        PessoaJuridicaNegada::query()->create([
            'usuario_uuid' => $user->uuid,
            'pessoa_uuid' => $empresaNegada['pessoa_uuid'],
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/usuarios/empresarial/{$user->uuid}/empresas");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.empresas')
            ->assertJsonPath('data.0.empresas.0.uuid', $empresaPermitida['empresa_uuid'])
            ->assertJsonMissing(['uuid' => $empresaNegada['empresa_uuid']]);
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

    private function createEmpresa(string $nome, string $nomeFantasia): array
    {
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $now = now();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cpf_cnpj' => preg_replace('/\\D/', '', (string) fake()->unique()->numerify('##############')),
            'empresa' => true,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.juridica')->insert([
            'pessoa_uuid' => $pessoaUuid,
            'uuid' => (string) Str::uuid(),
            'nome_fantasia' => $nomeFantasia,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
        ];
    }
}
