<?php

namespace Tests\Unit\Http\Controllers\Controladoria;

use App\Actions\Controladoria\PlanoDeContas\ListPlanoDeContasTreeAction;
use App\Http\Controllers\Controladoria\PlanoDeContasController;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Tests\TestCase;

class PlanoDeContasControllerTest extends TestCase
{
    public function test_index_accepts_empresa_uuid_filter_and_maps_it_to_uuid_pessoa(): void
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $action = $this->createMock(ListPlanoDeContasTreeAction::class);

        $empresaRepo->expects($this->once())
            ->method('getByUuids')
            ->with(['empresa-uuid-1'])
            ->willReturn(new Collection([
                (object) ['pessoa_uuid' => 'pessoa-uuid-1'],
            ]));

        $action->expects($this->once())
            ->method('execute')
            ->with(null, 15, ['pessoa-uuid-1'])
            ->willReturn(['data' => []]);

        $controller = new PlanoDeContasController($repo, $empresaRepo);
        $request = Request::create('/api/controladoria/plano-de-contas', 'GET', [
            'empresa_uuid' => 'empresa-uuid-1',
        ]);

        $response = $controller->index($request, $action);

        $this->assertSame(['data' => []], $response->getData(true));
    }

    public function test_index_merges_uuid_pessoa_filter_with_empresa_uuids(): void
    {
        $repo = $this->createMock(PlanoDeContaRepository::class);
        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $action = $this->createMock(ListPlanoDeContasTreeAction::class);

        $empresaRepo->expects($this->once())
            ->method('getByUuids')
            ->with(['empresa-uuid-1', 'empresa-uuid-2'])
            ->willReturn(new Collection([
                (object) ['pessoa_uuid' => 'pessoa-uuid-2'],
                (object) ['pessoa_uuid' => 'pessoa-uuid-3'],
            ]));

        $action->expects($this->once())
            ->method('execute')
            ->with('caixa', 30, ['pessoa-uuid-1', 'pessoa-uuid-2', 'pessoa-uuid-3'])
            ->willReturn(['data' => []]);

        $controller = new PlanoDeContasController($repo, $empresaRepo);
        $request = Request::create('/api/controladoria/plano-de-contas', 'GET', [
            'q' => 'caixa',
            'per_page' => 30,
            'uuid_pessoa' => 'pessoa-uuid-1',
            'empresa_uuids' => 'empresa-uuid-1, empresa-uuid-2',
        ]);

        $response = $controller->index($request, $action);

        $this->assertSame(['data' => []], $response->getData(true));
    }
}
