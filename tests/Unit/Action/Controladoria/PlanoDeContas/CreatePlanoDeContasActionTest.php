<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use App\Models\Crm\Empresa;
use Tests\TestCase;
use App\Actions\Controladoria\PlanoDeContas\CreatePlanoDeContasAction;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Support\Facades\DB;
use DomainException;

class CreatePlanoDeContasActionTest extends TestCase
{
    public function test_it_throws_when_uuid_empresa_missing()
    {
        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $vincRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new CreatePlanoDeContasAction($planoRepo, $vincRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $this->expectException(DomainException::class);
        $action->execute([]);
    }

    public function test_it_creates_plano_and_vinculos_and_applies_saldos()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $vincRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->getMockBuilder(SaldoInicialContaRepository::class)
            ->onlyMethods(['upsertByEmpresaPlanoUuid'])
            ->getMock();
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $plano = new \App\Models\Controladoria\PlanoDeContas();
        $plano->id = 123;
        $plano->uuid = 'plano-uuid';
        $plano->indice = '1.1';
        $plano->descricao = 'Teste';
        $plano->natureza_da_conta = 1;
        $plano->conta_sintetica = true;
        $plano->conta_fluxo = true;
        $plano->conta_bancaria = true;
        $plano->ativo = true;

        $planoRepo->expects($this->once())->method('findByIndice')->with('1.1')->willReturn(null);
        $planoRepo->expects($this->once())->method('create')->with($this->arrayHasKey('indice'))->willReturn($plano);

        $empresa1 = new Empresa();
        $empresa1->id = 11;
        $empresa1->uuid = '11111111-1111-1111-1111-111111111111';
        $empresa2 = new Empresa();
        $empresa2->id = 22;
        $empresa2->uuid = '22222222-2222-2222-2222-222222222222';

        $empresaRepo->expects($this->exactly(2))->method('findByUuid')
            ->willReturnOnConsecutiveCalls($empresa1, $empresa2);

        $vinc1 = new \App\Models\Controladoria\EmpresaPlanoDeContas();
        $vinc1->id = 201;
        $vinc1->uuid = 'empresa-plano-uuid-201';
        $vinc1->ativo = true;
        $vinc2 = new \App\Models\Controladoria\EmpresaPlanoDeContas();
        $vinc2->id = 202;
        $vinc2->uuid = 'empresa-plano-uuid-202';
        $vinc2->ativo = true;

        $vincRepo->expects($this->exactly(2))->method('firstOrCreateByEmpresaAndPlano')
            ->willReturnOnConsecutiveCalls($vinc1, $vinc2);

        $calls = [];
        $saldoRepo->expects($this->exactly(2))->method('upsertByEmpresaPlanoUuid')
            ->willReturnCallback(function ($vinculoUuid, $valor, $date, $empresaUuid) use (&$calls) {
                $calls[] = [$vinculoUuid, $valor, $date, $empresaUuid];
            });

        $data = [
            'indice' => '1.1',
            'uuid' => 'plano-uuid',
            'uuid_empresa' => [
                '11111111-1111-1111-1111-111111111111',
                '22222222-2222-2222-2222-222222222222'
            ],
            'conta_bancaria' => true,
            'saldos_iniciais' => [
                ['uuid_empresa' => '11111111-1111-1111-1111-111111111111', 'saldo_inicial' => 1000, 'data_saldo_inicial' => '2023-01-01'],
                ['uuid_empresa' => '22222222-2222-2222-2222-222222222222', 'saldo_inicial' => 500.5, 'data_saldo_inicial' => '2023-01-01']
            ],
            'banco_uuid' => 'banco-uuid-1',
            'agencia' => '1234',
            'agencia_digito' => '0',
            'conta' => '56789',
            'conta_digito' => '1',
            'data_saldo_inicial' => '2024-01-10',
            'saldo_inicial' => 200.75,
        ];

        $dadosRepo->expects($this->once())
            ->method('sync')
            ->with('plano-uuid', [[
                'uuid' => null,
                'banco_uuid' => 'banco-uuid-1',
                'agencia' => '1234',
                'agencia_digito' => '0',
                'conta' => '56789',
                'conta_digito' => '1',
                'data_saldo_inicial' => '2024-01-10',
                'saldo_inicial' => 200.75,
            ]]);

        $action = new CreatePlanoDeContasAction($planoRepo, $vincRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $result = $action->execute($data);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('plano', $result);
        $this->assertSame($plano, $result['plano']);
        $this->assertCount(2, $result['vinculos']);
        $this->assertEquals([
            ['empresa-plano-uuid-201', 1000.0, '2023-01-01', '11111111-1111-1111-1111-111111111111'],
            ['empresa-plano-uuid-202', 500.5, '2023-01-01', '22222222-2222-2222-2222-222222222222']
        ], $calls);
    }

    public function test_it_clears_dados_bancarios_when_conta_nao_banco()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $vincRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $plano = new \App\Models\Controladoria\PlanoDeContas();
        $plano->uuid = 'plano-uuid-nb';
        $plano->indice = '9.9';

        $planoRepo->method('findByIndice')->willReturn(null);
        $planoRepo->method('create')->willReturn($plano);

        $empresa = new Empresa();
        $empresa->uuid = 'empresa-uuid';
        $empresaRepo->method('findByUuid')->willReturn($empresa);

        $vinc = new \App\Models\Controladoria\EmpresaPlanoDeContas();
        $vinc->uuid = 'empresa-plano';
        $vinc->ativo = true;
        $vincRepo->method('firstOrCreateByEmpresaAndPlano')->willReturn($vinc);

        $dadosRepo->expects($this->once())
            ->method('deleteByPlanoUuid')
            ->with('plano-uuid-nb');

        $action = new CreatePlanoDeContasAction($planoRepo, $vincRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $action->execute([
            'indice' => '9.9',
            'uuid_empresa' => ['empresa-uuid'],
            'conta_bancaria' => false,
        ]);
    }

    public function test_it_throws_when_indice_missing()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $vincRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $action = new CreatePlanoDeContasAction($planoRepo, $vincRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('indice é obrigatório.');

        // provide uuid_empresa so normalizeEmpresas passes, but omit 'indice'
        $action->execute(['uuid_empresa' => '11111111-1111-1111-1111-111111111111']);
    }

    public function test_it_throws_when_empresa_not_found()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $vincRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $plano = new \App\Models\Controladoria\PlanoDeContas();
        $plano->id = 999;
        $plano->indice = '1.2';

        // return existing plano so code reaches getEmpresaOrFail
        $planoRepo->method('findByIndice')->willReturn($plano);

        // empresa not found -> make repo throw DomainException (mock cannot return null for typed method)
        $empresaRepo->method('findByUuid')->willThrowException(new DomainException("Empresa não encontrada para uuid_empresa: 00000000-0000-0000-0000-000000000000"));

        $action = new CreatePlanoDeContasAction($planoRepo, $vincRepo, $saldoRepo, $empresaRepo, $dadosRepo);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/^Empresa não encontrada para uuid_empresa:/');

        $action->execute([
            'indice' => '1.2',
            'uuid_empresa' => '00000000-0000-0000-0000-000000000000'
        ]);
    }
}
