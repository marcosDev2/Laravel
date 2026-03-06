<?php

namespace App\Http\Controllers\Faturamento\Conferencia;

use App\Actions\Faturamento\Conferencia\ApproveLancamentoAction;
use App\Actions\Faturamento\Conferencia\CreateConferenciaAnotacaoAction;
use App\Actions\Faturamento\Conferencia\DeleteConferenciaAnotacaoAction;
use App\Actions\Faturamento\Conferencia\ListConferenciaAction;
use App\Actions\Faturamento\Conferencia\ListConferenciaAnotacoesAction;
use App\Actions\Faturamento\Conferencia\ListConferenciaLogsAction;
use App\Actions\Faturamento\Conferencia\RejectLancamentoAction;
use App\Actions\Faturamento\Conferencia\ShowLancamentoAction;
use App\Actions\Faturamento\Conferencia\ShowConferenciaAnotacaoAction;
use App\Actions\Faturamento\Conferencia\UpdateLancamentoItemAction;
use App\Actions\Faturamento\Conferencia\UpdateConferenciaAnotacaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Faturamento\Conferencia\ApproveLancamentoRequest;
use App\Http\Requests\Faturamento\Conferencia\ListConferenciaRequest;
use App\Http\Requests\Faturamento\Conferencia\RejectLancamentoRequest;
use App\Http\Requests\Faturamento\Conferencia\StoreConferenciaAnotacaoRequest;
use App\Http\Requests\Faturamento\Conferencia\UpdateLancamentoItemRequest;
use App\Http\Requests\Faturamento\Conferencia\UpdateConferenciaAnotacaoRequest;

class ConferenciaController extends Controller
{
    public function __construct(
        private readonly ListConferenciaAction $listAction,
        private readonly ShowLancamentoAction $showAction,
        private readonly ApproveLancamentoAction $approveAction,
        private readonly RejectLancamentoAction $rejectAction,
        private readonly ListConferenciaAnotacoesAction $listAnotacoesAction,
        private readonly ShowConferenciaAnotacaoAction $showAnotacaoAction,
        private readonly CreateConferenciaAnotacaoAction $createAnotacaoAction,
        private readonly DeleteConferenciaAnotacaoAction $deleteAnotacaoAction,
        private readonly UpdateConferenciaAnotacaoAction $updateAnotacaoAction,
        private readonly UpdateLancamentoItemAction $updateLancamentoItemAction,
        private readonly ListConferenciaLogsAction $listLogsAction
    ) {
    }

    public function index(ListConferenciaRequest $request)
    {
        return response()->json($this->listAction->execute($request->validated()));
    }

    public function show(string $uuid)
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function update(UpdateLancamentoItemRequest $request, string $uuid)
    {
        return response()->json($this->updateLancamentoItemAction->execute($uuid, $request->validated()));
    }

    public function anotacoes(string $uuid)
    {
        return response()->json($this->listAnotacoesAction->execute($uuid));
    }

    public function logs(string $uuid)
    {
        return response()->json($this->listLogsAction->execute($uuid));
    }

    public function storeAnotacao(StoreConferenciaAnotacaoRequest $request, string $uuid)
    {
        return response()->json($this->createAnotacaoAction->execute($uuid, $request->validated()), 201);
    }

    public function updateAnotacao(UpdateConferenciaAnotacaoRequest $request, string $uuid, string $anotacao)
    {
        return response()->json($this->updateAnotacaoAction->execute($uuid, $anotacao, $request->validated()));
    }

    public function showAnotacao(string $uuid, string $anotacao)
    {
        return response()->json($this->showAnotacaoAction->execute($uuid, $anotacao));
    }

    public function destroyAnotacao(string $uuid, string $anotacao)
    {
        $this->deleteAnotacaoAction->execute($uuid, $anotacao);

        return response()->json(null, 204);
    }

    public function aprovar(ApproveLancamentoRequest $request, string $uuid)
    {
        return response()->json($this->approveAction->execute($uuid));
    }

    public function reprovar(RejectLancamentoRequest $request, string $uuid)
    {
        $motivo = $request->validated()['motivo_reprovacao_uuid'] ?? null;

        return response()->json($this->rejectAction->execute($uuid, $motivo));
    }

}
