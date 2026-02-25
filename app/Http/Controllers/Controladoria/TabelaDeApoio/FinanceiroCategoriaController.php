<?php

namespace App\Http\Controllers\Controladoria\TabelaDeApoio;

use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\ListFinanceiroCategoriaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria\StoreFinanceiroCategoriaRequest;
use App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria\UpdateFinanceiroCategoriaRequest;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\ShowFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\CreateFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\UpdateFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\DeleteFinanceiroCategoriaAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FinanceiroCategoriaController extends Controller
{
    public function __construct(
        private ListFinanceiroCategoriaAction $listAction,
        private ShowFinanceiroCategoriaAction $showAction,
        private CreateFinanceiroCategoriaAction $createAction,
        private UpdateFinanceiroCategoriaAction $updateAction,
        private DeleteFinanceiroCategoriaAction $deleteAction
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $result = $this->listAction->execute($request->all());
        return response()->json($result);
    }

    public function show(string $uuid): JsonResponse
    {
        $result = $this->showAction->execute($uuid);
        return response()->json($result);
    }

    public function store(StoreFinanceiroCategoriaRequest $request): JsonResponse
    {
        $result = $this->createAction->execute($request->validated());
        return response()->json($result, Response::HTTP_CREATED);
    }

    public function update(UpdateFinanceiroCategoriaRequest $request, string $uuid): JsonResponse
    {
        $result = $this->updateAction->execute($request->validated(), $uuid);
        
        return response()->json($result);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $this->deleteAction->execute($uuid);
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
