<?php

namespace Tests\Feature\Autorizacao;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class GrupoEmpresarialEmpresasTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_empresas_por_grupos_empresariais_returns_companies_grouped_by_group(): void
    {
        $user = $this->createUser(3);

        $grupoA = $this->createGrupoEmpresarial('GRUPO A');
        $grupoB = $this->createGrupoEmpresarial('GRUPO B');

        $empresaA = $this->createEmpresaNoGrupo($grupoA, 'EMPRESA A');
        $empresaB = $this->createEmpresaNoGrupo($grupoB, 'EMPRESA B');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/autorizacao/grupos-empresariais/empresas', [
                'grupo_uuids' => [$grupoA, $grupoB],
            ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.grupo_uuid', $grupoA)
            ->assertJsonPath('data.0.grupo_nome', 'GRUPO A')
            ->assertJsonPath('data.0.empresas.0.uuid', $empresaA['empresa_uuid'])
            ->assertJsonPath('data.1.grupo_uuid', $grupoB)
            ->assertJsonPath('data.1.grupo_nome', 'GRUPO B')
            ->assertJsonPath('data.1.empresas.0.uuid', $empresaB['empresa_uuid']);

        $responseShared = $this->actingAs($user, 'sanctum')
            ->getJson("/api/shared/autorizacao/grupos-empresariais/{$grupoA}/empresas");

        $responseShared->assertOk()
            ->assertJsonPath('data.uuid', $grupoA)
            ->assertJsonPath('data.nome', 'GRUPO A')
            ->assertJsonPath('data.tipo_pessoa_permitido_uuid', null)
            ->assertJsonPath('data.empresas.0.uuid', $empresaA['pessoa_uuid'])
            ->assertJsonPath('data.empresas.0.nome', 'EMPRESA A')
            ->assertJsonPath('data.empresas.0.cpf_cnpj', $empresaA['cpf_cnpj'])
            ->assertJsonMissingPath('data.created_at')
            ->assertJsonMissingPath('data.updated_at')
            ->assertJsonMissingPath('data.deleted_at')
            ->assertJsonMissingPath('data.tipo_pessoa_permitido');
    }

    public function test_shared_show_empresas_returns_404_for_group_outside_user_scope(): void
    {
        $user = $this->createUser(2);

        $grupoAllowed = $this->createGrupoEmpresarial('GRUPO A');
        $grupoDenied = $this->createGrupoEmpresarial('GRUPO B');

        $this->attachUserToGrupoEmpresarial($user, $grupoAllowed);
        $this->createEmpresaNoGrupo($grupoDenied, 'EMPRESA B');

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/shared/autorizacao/grupos-empresariais/{$grupoDenied}/empresas");

        $response->assertNotFound();
    }

    private function createUser(int $nivelAcesso): User
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
            'ativo' => true,
        ]);

        $grupo = PermissaoGrupo::create([
            'grupo_nome' => $nivelAcesso >= 3 ? 'ADMIN' : 'GRUPO CONTROLE',
            'nivel_acesso' => $nivelAcesso,
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $grupo->uuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function createGrupoEmpresarial(string $nome): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    /**
     * @return array{empresa_uuid: string, pessoa_uuid: string, cpf_cnpj: string}
     */
    private function createEmpresaNoGrupo(string $grupoUuid, string $nome): array
    {
        $now = now();
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();
        $cpfCnpj = Str::random(14);

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'cpf_cnpj' => $cpfCnpj,
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cliente' => true,
            'fornecedor' => false,
            'ativo' => true,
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

        DB::table('autorizacao.grupo_empresarial')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'cpf_cnpj' => $cpfCnpj,
        ];
    }

    private function attachUserToGrupoEmpresarial(User $user, string $grupoUuid): void
    {
        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
