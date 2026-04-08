<?php

namespace Tests\Feature\Comercial;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PessoaSocioCrudTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    public function test_upsert_creates_vinculo_for_existing_pessoa(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000199', 'PJ', 'Empresa Comercial LTDA');
        $pessoaSocioUuid = $this->createPessoa('12345678901', 'PF', 'Socio Existente', false);
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO-ADMINISTRADOR');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '123.456.789-01',
                        'nome' => 'Socio Existente Alterado',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 45.5,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.pessoa_uuid', $pessoaJuridicaUuid)
            ->assertJsonPath('data.socios.0.pessoa.uuid', $pessoaSocioUuid)
            ->assertJsonPath('data.socios.0.pessoa.nome', 'SOCIO EXISTENTE')
            ->assertJsonPath('data.socios.0.qualificacao.uuid', $qualificacaoUuid)
            ->assertJsonPath('data.socios.0.cota', 45.5);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $pessoaSocioUuid,
            'qualificacao_socio_uuid' => $qualificacaoUuid,
            'cota' => 45.5000,
        ]);

        $this->assertDatabaseHas('crm.socio', [
            'pessoa_uuid' => $pessoaSocioUuid,
        ]);

        $this->assertDatabaseHas('crm.pessoa', [
            'uuid' => $pessoaSocioUuid,
            'nome' => 'SOCIO EXISTENTE',
            'socio' => true,
        ]);
    }

    public function test_upsert_creates_missing_pessoa_automatically(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000188', 'PJ', 'Empresa Nova LTDA');
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '98765432100',
                        'nome' => 'Novo Socio',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 60,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.socios.0.pessoa.cpf_cnpj', '98765432100')
            ->assertJsonPath('data.socios.0.pessoa.nome', 'NOVO SOCIO')
            ->assertJsonPath('data.socios.0.pessoa.pf_pj', 'PF');

        $this->assertDatabaseHas('crm.pessoa', [
            'cpf_cnpj' => '98765432100',
            'nome' => 'NOVO SOCIO',
            'pf_pj' => 'PF',
            'socio' => true,
            'ativo' => true,
        ]);
    }

    public function test_upsert_updates_existing_vinculo_without_duplication(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000177', 'PJ', 'Empresa Update LTDA');
        $pessoaSocioUuid = $this->createPessoa('12345678902', 'PF', 'Socio Update', true);
        $qualificacaoInicialUuid = $this->createQualificacaoSocio('ADMINISTRADOR');
        $qualificacaoFinalUuid = $this->createQualificacaoSocio('DIRETOR');
        $this->createSocioEspecializacao($pessoaSocioUuid);

        DB::table('crm.socio_vinculo')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $pessoaSocioUuid,
            'qualificacao_socio_uuid' => $qualificacaoInicialUuid,
            'cota' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678902',
                        'nome' => 'Socio Update',
                        'qualificacao' => $qualificacaoFinalUuid,
                        'cota' => 70,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('data.socios.0.qualificacao.uuid', $qualificacaoFinalUuid)
            ->assertJsonPath('data.socios.0.cota', 70);

        $this->assertSame(
            1,
            DB::table('crm.socio_vinculo')
                ->where('pessoa_juridica_uuid', $pessoaJuridicaUuid)
                ->where('pessoa_socio_uuid', $pessoaSocioUuid)
                ->count()
        );

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $pessoaSocioUuid,
            'qualificacao_socio_uuid' => $qualificacaoFinalUuid,
            'cota' => 70.0000,
        ]);
    }

    public function test_upsert_keeps_existing_vinculos_not_sent_in_payload(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000166', 'PJ', 'Empresa Parcial LTDA');
        $qualificacaoAUuid = $this->createQualificacaoSocio('SOCIO A');
        $qualificacaoBUuid = $this->createQualificacaoSocio('SOCIO B');
        $socio1Uuid = $this->createPessoa('12345678903', 'PF', 'Socio Um', true);
        $socio2Uuid = $this->createPessoa('12345678904', 'PF', 'Socio Dois', true);
        $this->createSocioEspecializacao($socio1Uuid);
        $this->createSocioEspecializacao($socio2Uuid);

        DB::table('crm.socio_vinculo')->insert([
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
                'pessoa_socio_uuid' => $socio1Uuid,
                'qualificacao_socio_uuid' => $qualificacaoAUuid,
                'cota' => 40,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => (string) Str::uuid(),
                'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
                'pessoa_socio_uuid' => $socio2Uuid,
                'qualificacao_socio_uuid' => $qualificacaoBUuid,
                'cota' => 60,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678903',
                        'nome' => 'Socio Um',
                        'qualificacao' => $qualificacaoAUuid,
                        'cota' => 55,
                    ],
                ],
            ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data.socios');

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $socio1Uuid,
            'cota' => 55.0000,
        ]);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $socio2Uuid,
            'cota' => 60.0000,
        ]);
    }

    public function test_upsert_returns_422_for_nonexistent_pessoa_juridica(): void
    {
        $user = $this->createAuthenticatedUser();
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/comercial/pessoas/'.Str::uuid().'/socios', [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678905',
                        'nome' => 'Socio Invalido',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 10,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Pessoa juridica nao encontrada.');
    }

    public function test_upsert_returns_422_when_target_pessoa_is_pf(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaFisicaUuid = $this->createPessoa('12345678906', 'PF', 'Pessoa Fisica');
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaFisicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678907',
                        'nome' => 'Socio PF',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 20,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Somente pessoas juridicas podem ter socios vinculados.');
    }

    public function test_upsert_returns_422_for_invalid_qualificacao(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000155', 'PJ', 'Empresa Qualificacao LTDA');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678908',
                        'nome' => 'Socio Qualificacao',
                        'qualificacao' => (string) Str::uuid(),
                        'cota' => 20,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['socios.0.qualificacao']);
    }

    public function test_upsert_returns_422_when_socios_array_is_empty(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000144', 'PJ', 'Empresa Sem Socios LTDA');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['socios']);
    }

    public function test_upsert_returns_422_when_cota_is_out_of_range(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000133', 'PJ', 'Empresa Cota LTDA');
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678909',
                        'nome' => 'Socio Cota',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 120,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['socios.0.cota']);
    }

    public function test_upsert_rolls_back_all_changes_when_any_socio_fails(): void
    {
        $user = $this->createAuthenticatedUser();
        $pessoaJuridicaUuid = $this->createPessoa('12345678000122', 'PJ', 'Empresa Rollback LTDA');
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO');

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/comercial/pessoas/{$pessoaJuridicaUuid}/socios", [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678910',
                        'nome' => 'Socio Transacao',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 30,
                    ],
                    [
                        'cpf_cnpj' => '12345678000122',
                        'nome' => 'Empresa Rollback LTDA',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 70,
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Uma pessoa juridica nao pode ser socia de si mesma.');

        $this->assertDatabaseMissing('crm.pessoa', [
            'cpf_cnpj' => '12345678910',
        ]);

        $this->assertSame(0, DB::table('crm.socio_vinculo')->where('pessoa_juridica_uuid', $pessoaJuridicaUuid)->count());
    }

    private function createPessoa(string $cpfCnpj, string $pfPj, string $nome, bool $socio = false): string
    {
        $uuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => $cpfCnpj,
            'pf_pj' => $pfPj,
            'nome' => mb_strtoupper($nome),
            'socio' => $socio,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createSocioEspecializacao(string $pessoaUuid): void
    {
        DB::table('crm.socio')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createQualificacaoSocio(string $nome): string
    {
        self::$sequence++;
        $uuid = (string) Str::uuid();

        DB::table('crm.qualificacao_socio')->insert([
            'uuid' => $uuid,
            'codigo' => sprintf('Q%04d', self::$sequence),
            'nome' => $nome,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createAuthenticatedUser(): User
    {
        self::$sequence++;

        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => null,
            'email' => sprintf('pessoa-socio.%d@example.com', self::$sequence),
            'nome' => 'USUARIO PESSOA SOCIO ' . self::$sequence,
            'cpf' => str_pad((string) (14000000000 + self::$sequence), 11, '0', STR_PAD_LEFT),
            'senha' => Hash::make('secret123'),
            'ativo' => true,
        ]);
    }
}
