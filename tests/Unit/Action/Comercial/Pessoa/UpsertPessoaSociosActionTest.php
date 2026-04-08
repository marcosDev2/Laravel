<?php

namespace Tests\Unit\Action\Comercial\Pessoa;

use App\Actions\Comercial\Pessoa\UpsertPessoaSociosAction;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpsertPessoaSociosActionTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    private UpsertPessoaSociosAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(UpsertPessoaSociosAction::class);
    }

    public function test_execute_creates_missing_pessoa_and_vinculo(): void
    {
        $pessoaJuridicaUuid = $this->createPessoa('12345678000111', 'PJ', 'Empresa Unit LTDA');
        $pipelineUuid = $this->createPipeline($pessoaJuridicaUuid, 3);
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO UNIT');

        $result = $this->action->execute($pipelineUuid, [
            'socios' => [
                [
                    'cpf_cnpj' => '12345678901',
                    'nome' => 'Socio Unitario',
                    'qualificacao' => $qualificacaoUuid,
                    'cota' => 100,
                ],
            ],
        ]);

        $this->assertSame($pipelineUuid, $result['data']['pipeline_uuid']);
        $this->assertSame($pessoaJuridicaUuid, $result['data']['pessoa_uuid']);
        $this->assertCount(1, $result['data']['socios']);
        $this->assertSame('SOCIO UNITARIO', $result['data']['socios'][0]['pessoa']['nome']);
        $this->assertSame('12345678901', $result['data']['socios'][0]['pessoa']['cpf_cnpj']);

        $pessoaSocioUuid = DB::table('crm.pessoa')
            ->where('cpf_cnpj', '12345678901')
            ->value('uuid');

        $this->assertNotNull($pessoaSocioUuid);

        $this->assertDatabaseHas('crm.socio', [
            'pessoa_uuid' => $pessoaSocioUuid,
        ]);

        $this->assertDatabaseHas('crm.socio_vinculo', [
            'pessoa_juridica_uuid' => $pessoaJuridicaUuid,
            'pessoa_socio_uuid' => $pessoaSocioUuid,
            'qualificacao_socio_uuid' => $qualificacaoUuid,
            'cota' => 100,
        ]);
    }

    public function test_execute_rolls_back_when_any_socio_fails(): void
    {
        $pessoaJuridicaUuid = $this->createPessoa('12345678000122', 'PJ', 'Empresa Rollback Unit LTDA');
        $pipelineUuid = $this->createPipeline($pessoaJuridicaUuid, 3);
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO ROLLBACK');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Uma pessoa juridica nao pode ser socia de si mesma.');

        try {
            $this->action->execute($pipelineUuid, [
                'socios' => [
                    [
                        'cpf_cnpj' => '12345678902',
                        'nome' => 'Socio Valido',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 25,
                    ],
                    [
                        'cpf_cnpj' => '12345678000122',
                        'nome' => 'Empresa Rollback Unit LTDA',
                        'qualificacao' => $qualificacaoUuid,
                        'cota' => 75,
                    ],
                ],
            ]);
        } finally {
            $this->assertDatabaseMissing('crm.pessoa', [
                'cpf_cnpj' => '12345678902',
            ]);

            $this->assertSame(
                0,
                DB::table('crm.socio_vinculo')->where('pessoa_juridica_uuid', $pessoaJuridicaUuid)->count()
            );
        }
    }

    public function test_execute_throws_when_pipeline_is_not_in_funil_3(): void
    {
        $pessoaJuridicaUuid = $this->createPessoa('12345678000133', 'PJ', 'Empresa Funil Unit LTDA');
        $pipelineUuid = $this->createPipeline($pessoaJuridicaUuid, 2);
        $qualificacaoUuid = $this->createQualificacaoSocio('SOCIO FUNIL');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Os socios so podem ser gerenciados quando a pipeline estiver no funil 3.');

        $this->action->execute($pipelineUuid, [
            'socios' => [
                [
                    'cpf_cnpj' => '12345678903',
                    'nome' => 'Socio Fora Do Funil',
                    'qualificacao' => $qualificacaoUuid,
                    'cota' => 100,
                ],
            ],
        ]);
    }

    private function createPessoa(string $cpfCnpj, string $pfPj, string $nome): string
    {
        $uuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $uuid,
            'cpf_cnpj' => $cpfCnpj,
            'pf_pj' => $pfPj,
            'nome' => mb_strtoupper($nome),
            'socio' => false,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createQualificacaoSocio(string $nome): string
    {
        self::$sequence++;
        $uuid = (string) Str::uuid();

        DB::table('crm.qualificacao_socio')->insert([
            'uuid' => $uuid,
            'codigo' => sprintf('U%04d', self::$sequence),
            'nome' => $nome,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createPipeline(string $pessoaUuid, int $funil): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.pipeline')->insert([
            'uuid' => $uuid,
            'pessoa_uuid' => $pessoaUuid,
            'canal_origem_uuid' => $this->createCanalOrigem(),
            'consultor_venda_uuid' => $this->createConsultorVenda(),
            'funil' => $funil,
            'nome_contato' => 'CONTATO UNIT',
            'ativo' => true,
            'visualizada' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createCanalOrigem(): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.canal_origem')->insert([
            'uuid' => $uuid,
            'nome' => 'CANAL UNIT ' . self::$sequence,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createConsultorVenda(): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.consultor_venda')->insert([
            'uuid' => $uuid,
            'nome' => 'CONSULTOR UNIT ' . self::$sequence,
            'email' => 'consultor.unit.' . self::$sequence . '@example.com',
            'telefone' => '67999999999',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }
}
