<?php

namespace App\Http\Controllers\Shared;

use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\CreateFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\DeleteFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\ListFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\ShowFinanceiroCategoriaAction;
use App\Actions\Controladoria\TabelasDeApoio\FinanceiroCategoria\UpdateFinanceiroCategoriaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria\StoreFinanceiroCategoriaRequest;
use App\Http\Requests\Controladoria\Financeiro\FinanceiroCategoria\UpdateFinanceiroCategoriaRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FinanceiroCategoriaController extends Controller
{
    public function __construct(
        private readonly ListFinanceiroCategoriaAction $listAction,
        private readonly ShowFinanceiroCategoriaAction $showAction,
        private readonly CreateFinanceiroCategoriaAction $createAction,
        private readonly UpdateFinanceiroCategoriaAction $updateAction,
        private readonly DeleteFinanceiroCategoriaAction $deleteAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->listAction->execute($request->all()));
    }

    public function show(string $uuid): JsonResponse
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreFinanceiroCategoriaRequest $request): JsonResponse
    {
        return response()->json($this->createAction->execute($request->validated()), Response::HTTP_CREATED);
    }

    public function update(UpdateFinanceiroCategoriaRequest $request, string $uuid): JsonResponse
    {
        return response()->json($this->updateAction->execute($request->validated(), $uuid));
    }

    public function destroy(string $uuid): JsonResponse
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
