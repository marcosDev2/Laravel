<?php

namespace Tests\Unit\Action\Controladoria\PlanoDeContas;

use App\Actions\Controladoria\PlanoDeContas\CreatePlanoDeContasAction;
use App\Models\Controladoria\EmpresaPlanoDeContas;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Crm\Empresa;
use App\Repositories\Controladoria\EmpresaPlanoDeContasRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Controladoria\PlanoDeContasDadosBancariosRepository;
use App\Repositories\Controladoria\SaldoInicialContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreatePlanoDeContasContaBancariaOptionalTest extends TestCase
{
    public function test_it_defaults_conta_bancaria_to_false_when_not_sent_on_create(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($closure) {
            return $closure();
        });

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $vinculoRepo = $this->createMock(EmpresaPlanoDeContasRepository::class);
        $saldoRepo = $this->createMock(SaldoInicialContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $dadosRepo = $this->createMock(PlanoDeContasDadosBancariosRepository::class);

        $plano = new PlanoDeContas();
        $plano->uuid = 'plano-uuid';
        $plano->indice = '1.1.9';

        $planoRepo->expects($this->once())
            ->method('findByIndice')
            ->with('1.1.9')
            ->willReturn(null);

        $planoRepo->expects($this->once())
            ->method('create')
            ->with($this->callback(function (array $payload): bool {
                return $payload['indice'] === '1.1.9'
                    && $payload['conta_bancaria'] === false;
            }))
            ->willReturn($plano);

        $empresa = new Empresa();
        $empresa->uuid = 'empresa-uuid';
        $empresa->pessoa_uuid = 'pessoa-uuid';

        $empresaRepo->expects($this->once())
            ->method('getByPessoaUuid')
            ->with('pessoa-uuid')
            ->willReturn($empresa);

        $vinculo = new EmpresaPlanoDeContas();
        $vinculo->uuid = 'empresa-plano-uuid';
        $vinculo->ativo = true;

        $vinculoRepo->expects($this->once())
            ->method('firstOrCreateByEmpresaAndPlano')
            ->with('empresa-uuid', 'plano-uuid', 'pessoa-uuid')
            ->willReturn($vinculo);

        $dadosRepo->expects($this->once())
            ->method('deleteByPlanoUuid')
            ->with('plano-uuid');

        $action = new CreatePlanoDeContasAction(
            $planoRepo,
            $vinculoRepo,
            $saldoRepo,
            $empresaRepo,
            $dadosRepo
        );

        $result = $action->execute([
            'indice' => '1.1.9',
            'descricao' => 'Conta sem flag bancária',
            'natureza_da_conta' => 1,
            'conta_sintetica' => false,
            'conta_fluxo' => false,
            'uuid_pessoas' => ['pessoa-uuid'],
        ]);

        $this->assertSame($plano, $result['plano']);
        $this->assertCount(1, $result['vinculos']);
        $this->assertSame('empresa-uuid', $result['vinculos'][0]['empresa_uuid']);
    }
}
