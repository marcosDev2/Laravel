<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PipelinePessoaListTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_index_returns_only_active_posto_or_transportadora_with_uuid_and_nome(): void
    {
        $user = $this->createAuthenticatedUser();
        $postoUuid = $this->createPessoa([
            'nome' => 'ALFA POSTO',
            'posto' => true,
        ]);

        $transportadoraUuid = $this->createPessoa([
            'nome' => 'BETA TRANSPORTADORA',
            'transportadora' => true,
        ]);

        $this->createPessoa([
            'nome' => 'CLIENTE COMUM',
        ]);

        $this->createPessoa([
            'nome' => 'POSTO INATIVO',
            'posto' => true,
            'ativo' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines/pessoa');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.pessoa_uuid', $postoUuid)
            ->assertJsonPath('data.0.nome', 'ALFA POSTO')
            ->assertJsonPath('data.1.pessoa_uuid', $transportadoraUuid)
            ->assertJsonPath('data.1.nome', 'BETA TRANSPORTADORA');

        $this->assertSame(['pessoa_uuid', 'nome'], array_keys($response->json('data.0')));
        $this->assertSame(['pessoa_uuid', 'nome'], array_keys($response->json('data.1')));
    }

    public function test_index_filters_by_nome_when_informed(): void
    {
        $user = $this->createAuthenticatedUser();
        $this->createPessoa([
            'nome' => 'ALFA POSTO',
            'posto' => true,
        ]);

        $transportadoraUuid = $this->createPessoa([
            'nome' => 'BETA TRANSPORTADORA',
            'transportadora' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/comercial/pipelines/pessoa?nome=beta');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pessoa_uuid', $transportadoraUuid)
            ->assertJsonPath('data.0.nome', 'BETA TRANSPORTADORA');
    }

    private function createPessoa(array $overrides = []): string
    {
        self::$sequence++;

        $uuid = (string) Str::uuid();
        $documento = str_pad((string) (50000000000000 + self::$sequence), 14, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('crm.pessoa')->insert(array_merge([
            'uuid' => $uuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $documento,
            'pf_pj' => 'PJ',
            'nome' => 'PESSOA ' . self::$sequence,
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));

        return $uuid;
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('pipeline.pessoa.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PIPELINE PESSOA ' . self::$sequence,
            'cpf' => str_pad((string) (90000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
