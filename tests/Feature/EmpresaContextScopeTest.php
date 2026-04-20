<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmpresaContextScopeTest extends TestCase
{
    use RefreshDatabase;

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

    private function createPessoaJuridica(string $nome, bool $cliente = true): array
    {
        $now = now();
        $uuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => Str::random(14),
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cliente' => $cliente,
            'fornecedor' => false,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['uuid' => $uuid, 'nome' => $nome];
    }

    private function createEmpresa(string $pessoaUuid, bool $ativo = true): array
    {
        $now = now();
        $uuid = (string) Str::uuid();

        DB::table('crm.empresa')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => $ativo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['uuid' => $uuid, 'pessoa_uuid' => $pessoaUuid, 'ativo' => $ativo];
    }

    private function relateUserToPessoa(User $user, string $pessoaUuid): void
    {
        $now = now();
        $tipoUuid = DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', 'cliente')
            ->value('uuid');

        if (! $tipoUuid) {
            $tipoUuid = (string) Str::uuid();

            DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')->insert([
                'uuid' => $tipoUuid,
                'tipo' => 'cliente',
                'descricao' => 'Cliente',
                'coluna_validacao' => 'cliente',
                'ativo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $grupoUuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $grupoUuid,
            'nome' => 'Grupo '.Str::random(5),
            'tipo_pessoa_permitido_uuid' => $tipoUuid,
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

        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $user->uuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function test_empresas_are_scoped_to_related_and_active_context_in_crm_and_shared(): void
    {
        $user = $this->createUser();

        $pessoaAtiva = $this->createPessoaJuridica('Empresa Ativa');
        $pessoaInativa = $this->createPessoaJuridica('Empresa Inativa');

        $empresaAtiva = $this->createEmpresa($pessoaAtiva['uuid'], true);
        $empresaInativa = $this->createEmpresa($pessoaInativa['uuid'], false);

        $this->relateUserToPessoa($user, $pessoaAtiva['uuid']);
        $this->relateUserToPessoa($user, $pessoaInativa['uuid']);

        $responseCrm = $this->actingAs($user, 'sanctum')->getJson('/api/crm/empresas');
        $responseShared = $this->actingAs($user, 'sanctum')->getJson('/api/shared/empresas');

        $responseCrm->assertOk()->assertJsonCount(1, 'data')->assertJsonFragment(['uuid' => $empresaAtiva['uuid']]);
        $responseShared->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'uuid' => $pessoaAtiva['uuid'],
                'empresa_uuid' => $empresaAtiva['uuid'],
            ]);
        $this->assertFalse($responseCrm->json('data.0.uuid') === $empresaInativa['uuid']);
    }

    public function test_inactive_related_empresa_is_hidden_on_show(): void
    {
        $user = $this->createUser();

        $pessoa = $this->createPessoaJuridica('Empresa Desativada');
        $empresa = $this->createEmpresa($pessoa['uuid'], false);

        $this->relateUserToPessoa($user, $pessoa['uuid']);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/shared/empresas/{$empresa['uuid']}")
            ->assertNotFound();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/crm/empresas/{$empresa['uuid']}")
            ->assertNotFound();
    }

    public function test_shared_show_accepts_empresa_uuid_or_pessoa_uuid_and_returns_pessoa_uuid_as_uuid(): void
    {
        $user = $this->createUser();

        $pessoa = $this->createPessoaJuridica('Empresa Ativa');
        $empresa = $this->createEmpresa($pessoa['uuid'], true);

        $this->relateUserToPessoa($user, $pessoa['uuid']);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/shared/empresas/{$empresa['uuid']}")
            ->assertOk()
            ->assertJsonFragment([
                'uuid' => $pessoa['uuid'],
                'empresa_uuid' => $empresa['uuid'],
            ]);

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/shared/empresas/{$pessoa['uuid']}")
            ->assertOk()
            ->assertJsonFragment([
                'uuid' => $pessoa['uuid'],
                'empresa_uuid' => $empresa['uuid'],
            ]);
    }
}
