<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\UpdatePlanoDeContasAction;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Pessoa\Empresa\EmpresaRepository;
use DomainException;

class UpdatePlanoDeContasActionTest extends TestCase
{
    private function makePlanoObject(array $overrides = [])
    {
        return new class($overrides) extends \App\Models\Controladoria\PlanoDeContas {
            public function __construct($overrides = [])
            {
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
        $plano = $this->makePlanoObject(['id' => 42]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $empresaRepo->method('findByUuid')->willReturnCallback(function ($uuid) {
            if ($uuid === 'u1') {
                $e = new \App\Models\Pessoa\Empresa();
                $e->id = 10;
                return $e;
            }
            if ($uuid === 'u2') {
                $e = new \App\Models\Pessoa\Empresa();
                $e->id = 11;
                return $e;
            }
            return null;
        });

        $vinculoRepo->expects($this->once())->method('syncByPlanoId')->with($plano->id, [10, 11]);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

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
                $e = new \App\Models\Pessoa\Empresa();
                $e->id = 10;
                return $e;
            }
            return null;
        });

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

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

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);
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

        $vinculoRepo->expects($this->never())->method('syncByPlanoId');

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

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

        $vinculoRepo->expects($this->once())->method('syncByPlanoId')->with($plano->id, []);

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

        $action->execute('u', ['indice' => 'X.Y']);

        $this->assertSame('X.Y', $plano->indice);
        $this->assertSame('old', $plano->descricao);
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

        $saldoRepo->expects($this->never())->method('upsertByEmpresaPlanoId');

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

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
        $plano = $this->makePlanoObject(['id' => 7]);

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);

        $planoRepo->method('findByUuid')->willReturn($plano);

        $empresaRepo->method('findByUuid')->willReturnCallback(function ($uuid) {
            if ($uuid === 'e1') {
                $e = new \App\Models\Pessoa\Empresa();
                $e->id = 100;
                return $e;
            }
            return null;
        });

        // Action should still sync vínculos even when no explicit uuid_empresa provided
        $vinculoRepo->expects($this->once())->method('syncByPlanoId')->with($plano->id, []);

        // expect vinculo create and return model instance with id
        $vinculoRepo->method('firstOrCreateByEmpresaAndPlano')->willReturnCallback(function ($empresaId, $planoId) {
            $v = new \App\Models\Controladoria\EmpresaPlanoDeContas();
            $v->id = 555;
            return $v;
        });

        $saldoRepo->expects($this->once())->method('upsertByEmpresaPlanoId')->with(555, 150.0, '2023-02-03');

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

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

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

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
                $e = new \App\Models\Pessoa\Empresa();
                $e->id = 1;
                return $e;
            }
            return null;
        });

        $vinculoRepo->method('firstOrCreateByEmpresaAndPlano')->willReturnCallback(function ($empresaId, $planoId) {
            $v = new \App\Models\Controladoria\EmpresaPlanoDeContas();
            $v->id = 2;
            return $v;
        });

        // make saldoRepo throw to simulate failure during transaction
        $saldoRepo->method('upsertByEmpresaPlanoId')->will($this->throwException(new \Exception('boom')));

        $action = new UpdatePlanoDeContasAction($planoRepo, $vinculoRepo, $saldoRepo, $empresaRepo);

        $data = [
            'indice' => 'i',
            'saldos_iniciais' => [
                ['uuid_empresa' => 'e1', 'saldo_inicial' => '1', 'data_saldo_inicial' => '2023-01-01'],
            ],
        ];

        $action->execute('x', $data);
    }
}
