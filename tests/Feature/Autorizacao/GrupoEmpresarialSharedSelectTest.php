<?php

namespace Tests\Feature\Autorizacao;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Models\Autorizacao\PermissaoGrupo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class GrupoEmpresarialSharedSelectTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_and_autorizacao_select_return_only_scoped_groups_for_non_super_admin(): void
    {
        $user = $this->createUser();
        $this->createPermissionGroupForUser($user, 2);
        $tipoPessoaPermitidoUuid = $this->createTipoPessoaPermitido('PJ');
        $groupAUuid = $this->createGrupoEmpresarial('GRUPO A', $tipoPessoaPermitidoUuid);
        $groupBUuid = $this->createGrupoEmpresarial('GRUPO B', $tipoPessoaPermitidoUuid);
        $this->attachUserToGrupoEmpresarial($user, $groupAUuid);

        $responseShared = $this->actingAs($user, 'sanctum')
            ->getJson('/api/shared/autorizacao/grupos-empresariais/select');

        $responseAutorizacao = $this->actingAs($user, 'sanctum')
            ->getJson('/api/autorizacao/grupos-empresariais/select');

        $responseShared->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['label' => 'GRUPO A'])
            ->assertJsonFragment(['tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid])
            ->assertJsonFragment(['tipo_pessoa_permitido_tipo' => 'PJ'])
            ->assertJsonMissing(['label' => 'GRUPO B']);

        $responseAutorizacao->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['label' => 'GRUPO A'])
            ->assertJsonFragment(['label' => 'GRUPO B']);
    }

    public function test_shared_and_autorizacao_select_return_all_groups_for_super_admin(): void
    {
        $user = $this->createUser();
        $this->createPermissionGroupForUser($user, 3);
        $tipoPessoaPermitidoUuid = $this->createTipoPessoaPermitido('PJ');
        $this->createGrupoEmpresarial('GRUPO A', $tipoPessoaPermitidoUuid);
        $this->createGrupoEmpresarial('GRUPO B', $tipoPessoaPermitidoUuid);

        $responseShared = $this->actingAs($user, 'sanctum')
            ->getJson('/api/shared/autorizacao/grupos-empresariais/select');

        $responseAutorizacao = $this->actingAs($user, 'sanctum')
            ->getJson('/api/autorizacao/grupos-empresariais/select');

        $responseShared->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['label' => 'GRUPO A'])
            ->assertJsonFragment(['tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid])
            ->assertJsonFragment(['tipo_pessoa_permitido_tipo' => 'PJ'])
            ->assertJsonFragment(['label' => 'GRUPO B']);

        $responseAutorizacao->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['label' => 'GRUPO A'])
            ->assertJsonFragment(['label' => 'GRUPO B']);
    }

    private function createUser(): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => '11144477735',
            'senha' => Hash::make('Admin@123'),
            'email' => 'admin@example.com',
            'nome' => 'Admin',
            'status' => true,
            'ativo' => true,
        ]);
    }

    private function createPermissionGroupForUser(User $user, int $nivelAcesso): void
    {
        $group = PermissaoGrupo::create([
            'grupo_nome' => $nivelAcesso >= 3 ? 'ADMIN' : 'GRUPO CONTROLE',
            'nivel_acesso' => $nivelAcesso,
        ]);

        DB::table('autorizacao.usuario_permissao_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_uuid' => $group->uuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createGrupoEmpresarial(string $nome, ?string $tipoPessoaPermitidoUuid = null): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $tipoPessoaPermitidoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createTipoPessoaPermitido(string $tipo): string
    {
        $uuid = (string) Str::uuid();
        $colunaValidacao = 'coluna_' . Str::lower(Str::replace('-', '', $uuid));

        GrupoEmpresarialTipoPessoaPermitido::query()->create([
            'uuid' => $uuid,
            'tipo' => $tipo,
            'descricao' => $tipo,
            'coluna_validacao' => $colunaValidacao,
            'ativo' => true,
        ]);

        return $uuid;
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
