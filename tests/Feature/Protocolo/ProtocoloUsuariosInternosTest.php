<?php

namespace Tests\Feature\Protocolo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProtocoloUsuariosInternosTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuarios_internos_retornam_so_usuarios_aproms(): void
    {
        $empresaAproms = $this->createPessoa('APROMS', [
            'empresa' => true,
            'cpf_cnpj' => '04369329000185',
        ]);
        $this->createEmpresa($empresaAproms);
        $empresaExterna = $this->createPessoa('Empresa Externa', [
            'empresa' => true,
            'cpf_cnpj' => '99888777000155',
        ]);
        $this->createEmpresa($empresaExterna);

        $grupoAproms = $this->createGrupoEmpresarial('APROMS', 'empresa');

        $actor = $this->createUser('admin.aproms@example.com', '11144477735', $empresaAproms);
        $this->linkUserToGrupo($actor->uuid, $grupoAproms);
        $this->linkPessoaToGrupo($grupoAproms, $empresaAproms);

        $usuarioInterno = $this->createUser('interno.aproms@example.com', '22233344455', $empresaAproms);
        $usuarioExterno = $this->createUser('externo@example.com', '33344455566', $empresaExterna);

        $user = $this->userWithContext($actor, [
            'contexto_tipo_pessoa' => 'empresa',
            'contexto_pessoa_uuid' => $empresaAproms,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/protocolo/usuarios-internos');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['uuid' => $actor->uuid])
            ->assertJsonFragment(['uuid' => $usuarioInterno->uuid])
            ->assertJsonMissing(['uuid' => $usuarioExterno->uuid]);
    }

    public function test_usuarios_internos_retornam_usuarios_aproms_mesmo_com_contexto_ecommerce(): void
    {
        $empresaAproms = $this->createPessoa('APROMS', [
            'empresa' => true,
            'cpf_cnpj' => '04369329000185',
        ]);
        $this->createEmpresa($empresaAproms);
        $empresaApromsSecundaria = $this->createPessoa('APROMS Secundaria', [
            'empresa' => true,
            'cpf_cnpj' => '37.168.145/0001-06',
        ]);
        $this->createEmpresa($empresaApromsSecundaria);
        $empresaEcommerce = $this->createPessoa('E-COMMERCE', [
            'empresa' => true,
            'cpf_cnpj' => '99888777000155',
        ]);
        $this->createEmpresa($empresaEcommerce);

        $grupoEcommerce = $this->createGrupoEmpresarial('E-COMMERCE', 'empresa');

        $actor = $this->createUser('admin.ecommerce@example.com', '11144477735', $empresaEcommerce);
        $this->linkUserToGrupo($actor->uuid, $grupoEcommerce);
        $this->linkPessoaToGrupo($grupoEcommerce, $empresaEcommerce);

        $usuarioAproms = $this->createUser('interno.aproms@example.com', '22233344455', $empresaAproms);
        $usuarioApromsSecundaria = $this->createUser('interno.aproms.secundaria@example.com', '44455566677', $empresaApromsSecundaria);
        $usuarioEcommerce = $this->createUser('interno.ecommerce@example.com', '33344455566', $empresaEcommerce);

        $user = $this->userWithContext($actor, [
            'contexto_tipo_pessoa' => 'empresa',
            'contexto_pessoa_uuid' => $empresaEcommerce,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/protocolo/usuarios-internos');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['uuid' => $usuarioAproms->uuid])
            ->assertJsonFragment(['uuid' => $usuarioApromsSecundaria->uuid])
            ->assertJsonMissing(['uuid' => $usuarioEcommerce->uuid]);
    }

    public function test_usuarios_internos_podem_ser_filtrados_por_busca(): void
    {
        $empresaAproms = $this->createPessoa('APROMS', [
            'empresa' => true,
            'cpf_cnpj' => '04369329000185',
        ]);
        $this->createEmpresa($empresaAproms);

        $grupoAproms = $this->createGrupoEmpresarial('APROMS', 'empresa');

        $actor = $this->createUser('admin.aproms@example.com', '11144477735', $empresaAproms);
        $this->linkUserToGrupo($actor->uuid, $grupoAproms);
        $this->linkPessoaToGrupo($grupoAproms, $empresaAproms);

        $this->createUser('financeiro.aproms@example.com', '22233344455', $empresaAproms);
        $this->createUser('operacoes.aproms@example.com', '33344455566', $empresaAproms);

        $user = $this->userWithContext($actor, [
            'contexto_tipo_pessoa' => 'empresa',
            'contexto_pessoa_uuid' => $empresaAproms,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/protocolo/usuarios-internos?search=financeiro');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'financeiro.aproms@example.com');
    }

    private function createUser(string $email, string $cpf, string $pessoaUuid): User
    {
        return User::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'cpf' => $cpf,
            'senha' => Hash::make('Senha@123'),
            'email' => $email,
            'nome' => Str::before($email, '@'),
            'status' => true,
        ]);
    }

    private function createGrupoEmpresarial(string $nome, string $tipo): string
    {
        $uuid = (string) Str::uuid();

        DB::table('autorizacao.grupo_empresarial_grupo')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'tipo_pessoa_permitido_uuid' => $this->tipoUuid($tipo),
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $uuid;
    }

    private function createPessoa(string $nome, array $attributes = []): string
    {
        $uuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert(array_merge([
            'uuid' => $uuid,
            'pf_pj' => 'PJ',
            'nome' => $nome,
            'cpf_cnpj' => preg_replace('/\D/', '', $attributes['cpf_cnpj'] ?? (string) random_int(10000000000000, 99999999999999)),
            'empresa' => false,
            'transportadora' => false,
            'posto' => false,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], array_diff_key($attributes, ['nome_fantasia' => true])));

        if (isset($attributes['nome_fantasia'])) {
            DB::table('crm.juridica')->insert([
                'pessoa_uuid' => $uuid,
                'uuid' => (string) Str::uuid(),
                'nome_fantasia' => $attributes['nome_fantasia'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $uuid;
    }

    private function createEmpresa(string $pessoaUuid, bool $ativo = true): string
    {
        $uuid = (string) Str::uuid();

        DB::table('crm.empresa')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => $ativo,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function linkUserToGrupo(string $userUuid, string $grupoUuid): void
    {
        DB::table('autorizacao.usuario_empresarial_grupo')->insert([
            'uuid' => (string) Str::uuid(),
            'usuario_uuid' => $userUuid,
            'grupo_empresarial_uuid' => $grupoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function linkPessoaToGrupo(string $grupoUuid, string $pessoaUuid): void
    {
        DB::table('autorizacao.grupo_empresarial')->insert([
            'uuid' => (string) Str::uuid(),
            'grupo_empresarial_uuid' => $grupoUuid,
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function tipoUuid(string $tipo): string
    {
        return (string) DB::table('autorizacao.grupo_empresarial_tipo_pessoa_permitido')
            ->where('tipo', $tipo)
            ->value('uuid');
    }

    private function userWithContext(User $user, array $contexto): User
    {
        $token = $user->createToken('access_token', ['access'])->accessToken;

        $token->forceFill([
            'contexto_tipo_pessoa' => $contexto['contexto_tipo_pessoa'] ?? null,
            'contexto_pessoa_uuid' => $contexto['contexto_pessoa_uuid'] ?? null,
        ])->save();

        return $user->withAccessToken($token);
    }
}
