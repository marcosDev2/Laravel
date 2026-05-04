<?php

namespace App\Http\Controllers\Faturamento\TabelaDeApoio;

use App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao\CreateMotivoReprovacaoAction;
use App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao\DeleteMotivoReprovacaoAction;
use App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao\ListMotivoReprovacaoAction;
use App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao\ShowMotivoReprovacaoAction;
use App\Actions\Faturamento\TabelaDeApoio\MotivoReprovacao\UpdateMotivoReprovacaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\TabelaDeApoio\MotivoReprovacao\StoreMotivoReprovacaoRequest;
use App\Http\Requests\Faturamento\TabelaDeApoio\MotivoReprovacao\UpdateMotivoReprovacaoRequest;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\Request;

class MotivoReprovacaoController extends Controller
{
    public function __construct(
        private readonly ListMotivoReprovacaoAction $listAction,
        private readonly ShowMotivoReprovacaoAction $showAction,
        private readonly CreateMotivoReprovacaoAction $createAction,
        private readonly UpdateMotivoReprovacaoAction $updateAction,
        private readonly DeleteMotivoReprovacaoAction $deleteAction
    ) {
    }

    public function index(Request $request)
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function show(string $uuid)
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreMotivoReprovacaoRequest $request)
    {
        $payload = $this->createAction->execute($request->validated());

        return response()->json($payload, 201);
    }

    public function update(UpdateMotivoReprovacaoRequest $request, string $uuid)
    {
        $payload = $this->updateAction->execute($uuid, $request->validated());

        return response()->json($payload);
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, 204);
    }
}
