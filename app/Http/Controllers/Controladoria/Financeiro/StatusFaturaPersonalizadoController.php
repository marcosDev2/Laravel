<?php

namespace App\Http\Controllers\Controladoria\Financeiro;


use App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado\CreateStatusFaturaPersonalizadoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado\DeleteStatusFaturaPersonalizadoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado\ListStatusFaturaPersonalizadoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado\ShowStatusFaturaPersonalizadoAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\StatusFaturaPersonalizado\UpdateStatusFaturaPersonalizadoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\StatusFaturaPersonalizado\StoreStatusFaturaPersonalizadoRequest;
use App\Http\Requests\Controladoria\Financeiro\StatusFaturaPersonalizado\UpdateStatusFaturaPersonalizadoRequest;
use Illuminate\Http\Request;

class StatusFaturaPersonalizadoController extends Controller
{
    public function __construct(
        private readonly ListStatusFaturaPersonalizadoAction $listAction,
        private readonly ShowStatusFaturaPersonalizadoAction $showAction,
        private readonly CreateStatusFaturaPersonalizadoAction $createAction,
        private readonly UpdateStatusFaturaPersonalizadoAction $updateAction,
        private readonly DeleteStatusFaturaPersonalizadoAction $deleteAction
    ) {
    }

    public function index(Request $request)
    {
        return response()->json($this->listAction->execute($request->all()));
    }

    public function show(string $uuid)
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreStatusFaturaPersonalizadoRequest $request)
    {
        $payload = $this->createAction->execute($request->validated());

        return response()->json($payload, 201);
    }

    public function update(UpdateStatusFaturaPersonalizadoRequest $request, string $uuid)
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
