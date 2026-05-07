<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use App\Models\Crm\Empresa;
use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\UpdatePlanoDeContasAction;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\OperacaoPadraoEmpresaRepository;
use App\Repositories\Controladoria\ParametroPorEmpresaRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use App\Repositories\Crm\EmpresaRepository;
use DomainException;

class UpdatePlanoDeContasActionTest extends TestCase
{
    private function makePlanoObject(array $overrides = [])
    {
        return new class($overrides) extends \App\Models\Controladoria\PlanoDeContas {
            public function __construct($overrides = [])
            {
                if (!array_key_exists('uuid', $overrides)) {
                    $this->uuid = 'plano-test-uuid';
                }

                foreach ($overrides as $k => $v) {
                    $this->$k = $v;
                }
            }

            // override update to avoid DB interaction
            public function update(array $attributes = [], array $options = [])
            {
                foreach ($attributes as $k => $v) {
                    $this->$k = $v;
                }
                return true;
            }
        };
    }

    public function test_it_normalizes_uuid_empresa_removing_empty_and_duplicates()
    {
        $plano = $this->makePlanoObject(['id' => 42, 'uuid' => 'plano-uuid-1']);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $empresaRepo->method('findByUuid')->willReturnCallback(function ($uuid) {
            if ($uuid === 'u1' || $uuid === 'u2') {
                $e = new Empresa();
                $e->uuid = $uuid;
                return $e;
            }
            return null;
        });

        $vinculoRepo->expects($this->once())->method('syncByPlanoUuid')->with('plano-uuid-1', ['u1', 'u2']);

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $data = [
            'uuid_empresa' => ['', 'u1', 'u2', 'u1'],
            'indice' => 'new.indice'
        ];

        $action->execute('any-uuid', $data);
    }

    public function test_it_throws_when_any_uuid_empresa_does_not_exist()
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Empresas não encontradas: mx');

        $plano = $this->makePlanoObject();
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $empresaRepo->method('findByUuid')->willReturnCallback(function ($uuid) {
            if ($uuid === 'u1') {
                $e = new Empresa();
                $e->uuid = 'u1';
                return $e;
            }
            return null;
        });

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $action->execute('any', ['uuid_empresa' => ['u1', 'mx'], 'indice' => 'i']);
    }

    public function test_it_throws_when_plano_uuid_not_found()
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Plano de contas não encontrado.');

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn(null);

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);
        $action->execute('nope', ['uuid_empresa' => [], 'indice' => 'i']);
    }

    public function test_it_blocks_converting_analitica_into_sintetica_when_subcontas_exist()
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Conta analítica com subcontas não pode ser convertida para sintética.');

        $plano = $this->makePlanoObject([
            'id' => 1,
            'indice' => '1.1',
            'conta_sintetica' => false,
        ]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);
        $planoRepo->expects($this->once())->method('hasSubContas')->with('1.1')->willReturn(true);

        $vinculoRepo->expects($this->never())->method('syncByPlanoUuid');

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $action->execute('any', [
            'indice' => '1.1',
            'conta_sintetica' => true,
        ]);
    }

    public function test_it_updates_plano_fields_using_defaults_when_missing()
    {
        $plano = $this->makePlanoObject(['id' => 99, 'descricao' => 'old']);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        // no empresas expected: ensure repositorio de empresas não é consultado
        $empresaRepo->expects($this->never())->method('findByUuid');

        $vinculoRepo->expects($this->once())->method('syncByPlanoUuid')->with($plano->uuid, []);

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $action->execute('u', ['indice' => 'X.Y']);

        $this->assertSame('X.Y', $plano->indice);
        $this->assertSame('old', $plano->descricao);
    }

    public function test_it_rebases_descendants_when_indice_changes()
    {
        $plano = $this->makePlanoObject(['id' => 101, 'indice' => '3.3', 'uuid' => 'uuid-rebase']);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $operacaoPadraoEmpresaRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $parametroPorEmpresaRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $planoRepo->expects($this->once())
            ->method('rebaseIndice')
            ->with('3.3', '4.4');

        $action = new UpdatePlanoDeContasAction(
            $planoRepo,
            $vinculoRepo,
            $historicoRepo,
            $operacaoPadraoEmpresaRepo,
            $parametroPorEmpresaRepo,
            $saldoRepo,
            $empresaRepo,
            $dadosRepo
        );

        $action->execute('uuid-rebase', [
            'indice' => '4.4',
        ]);
    }

    public function test_it_ignores_invalid_saldos_iniciais_items()
    {
        $plano = $this->makePlanoObject(['id' => 5]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        // nenhum empresa encontrado - but saldo items invalid so saldoRepo shouldn't be called
        // do not configure empresaRepo (not called because saldo items are invalid)

        $saldoRepo->expects($this->never())->method('upsertByEmpresaPlanoUuid');

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $data = [
            'indice' => 'i',
            'saldos_iniciais' => [
                ['uuid_empresa' => '', 'saldo_inicial' => null],
                ['uuid_empresa' => 'u', 'saldo_inicial' => null],
            ],
        ];

        $action->execute('x', $data);
    }

    public function test_it_upserts_saldo_inicial_for_each_valid_item_and_parses_date()
    {
        $plano = $this->makePlanoObject(['id' => 7, 'uuid' => 'plano-uuid-2']);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $empresaRepo->method('findByUuid')->willReturnCallback(function ($uuid) {
            if ($uuid === 'e1') {
                $e = new Empresa();
                $e->uuid = 'e1';
                return $e;
            }
            return null;
        });

        // Action should still sync vínculos even when no explicit uuid_empresa provided
        $vinculoRepo->expects($this->once())->method('syncByPlanoUuid')->with('plano-uuid-2', []);

        // expect vinculo create and return model instance with id
        $vinculoRepo->method('firstOrCreateByEmpresaAndPlano')->willReturnCallback(function ($empresaUuid, $planoUuid) {
            $v = new \App\Models\Controladoria\EmpresaPlanoDeContas();
            $v->uuid = 'empresa-plano-uuid-1';
            return $v;
        });

        $saldoRepo->expects($this->once())->method('upsertByEmpresaPlanoUuid')->with('empresa-plano-uuid-1', 150.0, '2023-02-03', 'e1');

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $data = [
            'indice' => 'i',
            'saldos_iniciais' => [
                ['uuid_empresa' => 'e1', 'saldo_inicial' => '150', 'data_saldo_inicial' => '2023-02-03 12:00:00'],
            ],
        ];

        $action->execute('x', $data);
    }

    public function test_it_throws_when_saldo_inicial_empresa_not_found()
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Empresa não encontrada para saldo inicial: missing');

        $plano = $this->makePlanoObject(['id' => 8]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);
        // simulate empresa not found for the saldo initial uuid
        $empresaRepo->method('findByUuid')->willReturn(null);

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $data = [
            'indice' => 'i',
            'saldos_iniciais' => [
                ['uuid_empresa' => 'missing', 'saldo_inicial' => '1', 'data_saldo_inicial' => '2023-01-01'],
            ],
        ];

        $action->execute('x', $data);
    }

    public function test_it_throws_when_any_step_fails_inside_transaction()
    {
        $this->expectException(\Exception::class);

        $plano = $this->makePlanoObject(['id' => 77]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);
        $empresaRepo->method('findByUuid')->willReturnCallback(function ($uuid) {
            if ($uuid === 'e1') {
                $e = new Empresa();
                $e->uuid = 'e1';
                return $e;
            }
            return null;
        });

        $vinculoRepo->method('firstOrCreateByEmpresaAndPlano')->willReturnCallback(function ($empresaUuid, $planoUuid) {
            $v = new \App\Models\Controladoria\EmpresaPlanoDeContas();
            $v->uuid = 'empresa-plano-uuid-2';
            return $v;
        });

        // make saldoRepo throw to simulate failure during transaction
        $saldoRepo->method('upsertByEmpresaPlanoUuid')->will($this->throwException(new \Exception('boom')));

        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $data = [
            'indice' => 'i',
            'saldos_iniciais' => [
                ['uuid_empresa' => 'e1', 'saldo_inicial' => '1', 'data_saldo_inicial' => '2023-01-01'],
            ],
        ];

        $action->execute('x', $data);
    }

    public function test_it_syncs_dados_bancarios_when_flagged_as_banco()
    {
        $plano = $this->makePlanoObject(['id' => 55]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $operacaoPadraoEmpresaRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $parametroPorEmpresaRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $dadosRepo->expects($this->once())
            ->method('sync')
            ->with($plano->uuid, [[
                'uuid' => 'db-uuid-1',
                'banco_uuid' => 'b1',
                'agencia' => '1234',
                'agencia_digito' => '0',
                'conta' => '56789',
                'conta_digito' => '1',
                'data_saldo_inicial' => '2024-02-01',
                'saldo_inicial' => 55.5,
            ]], ['del-1']);

        $action = new UpdatePlanoDeContasAction(
            $planoRepo,
            $vinculoRepo,
            $historicoRepo,
            $operacaoPadraoEmpresaRepo,
            $parametroPorEmpresaRepo,
            $saldoRepo,
            $empresaRepo,
            $dadosRepo
        );

        $action->execute('uuid', [
            'indice' => 'same',
            'conta_bancaria' => true,
            'dados_bancarios_uuid' => 'db-uuid-1',
            'banco_uuid' => 'b1',
            'agencia' => '1234',
            'agencia_digito' => '0',
            'conta' => '56789',
            'conta_digito' => '1',
            'data_saldo_inicial' => '2024-02-01',
            'saldo_inicial' => 55.5,
            'dados_bancarios_deleted_uuids' => ['del-1'],
        ]);
    }

    public function test_it_deletes_dados_bancarios_when_nao_banco()
    {
        $plano = $this->makePlanoObject(['id' => 56]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $operacaoPadraoEmpresaRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $parametroPorEmpresaRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $dadosRepo->expects($this->once())
            ->method('deleteByPlanoUuid')
            ->with($plano->uuid);

        $action = new UpdatePlanoDeContasAction(
            $planoRepo,
            $vinculoRepo,
            $historicoRepo,
            $operacaoPadraoEmpresaRepo,
            $parametroPorEmpresaRepo,
            $saldoRepo,
            $empresaRepo,
            $dadosRepo
        );

        $action->execute('uuid', [
            'indice' => 'same',
            'conta_bancaria' => false,
        ]);
    }

    public function test_it_preserves_existing_dados_bancarios_when_conta_bancaria_is_omitted()
    {
        $plano = $this->makePlanoObject([
            'id' => 57,
            'uuid' => 'plano-banco-ativo',
            'conta_bancaria' => true,
        ]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $operacaoPadraoEmpresaRepo = $this->createMock(OperacaoPadraoEmpresaRepository::class);
        $parametroPorEmpresaRepo = $this->createMock(ParametroPorEmpresaRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $dadosRepo->expects($this->never())->method('deleteByPlanoUuid');
        $dadosRepo->expects($this->never())->method('sync');

        $action = new UpdatePlanoDeContasAction(
            $planoRepo,
            $vinculoRepo,
            $historicoRepo,
            $operacaoPadraoEmpresaRepo,
            $parametroPorEmpresaRepo,
            $saldoRepo,
            $empresaRepo,
            $dadosRepo
        );

        $action->execute('uuid', [
            'indice' => 'same',
        ]);

        $this->assertTrue($plano->conta_bancaria);
    }
}
