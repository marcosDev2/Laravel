<?php

namespace App\Http\Controllers\Controladoria\Financeiro\GestaoFinanceira;

use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\CreateFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\DeleteFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ListFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\ShowFinanceiroFaturaAction;
use App\Actions\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\UpdateFinanceiroFaturaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\StoreFinanceiroFaturaRequest;
use App\Http\Requests\Controladoria\Financeiro\GestaoFinanceira\FinanceiroFatura\UpdateFinanceiroFaturaRequest;
use Illuminate\Http\Request;

class FinanceiroFaturaController extends Controller
{
    public function __construct(
        private ListFinanceiroFaturaAction $listAction,
        private ShowFinanceiroFaturaAction $showAction,
        private CreateFinanceiroFaturaAction $createAction,
        private UpdateFinanceiroFaturaAction $updateAction,
        private DeleteFinanceiroFaturaAction $deleteAction
    ) {
    }

    public function index(Request $request)
    {
        return $this->listAction->execute($request->all());
    }

    public function show(string $uuid)
    {
        return $this->showAction->execute($uuid);
    }

    public function store(StoreFinanceiroFaturaRequest $request)
    {
        $fatura = $this->createAction->execute($request->validated());
        return response()->json($fatura, 201);
    }

    public function update(UpdateFinanceiroFaturaRequest $request, string $uuid)
    {
        $fatura = $this->updateAction->execute($request->validated(), $uuid);
        return response()->json($fatura);
    }

    public function destroy(string $uuid)
    {
        $this->deleteAction->execute($uuid);
        return response()->json(null, 204);
    }
}
