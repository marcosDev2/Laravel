<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\CreateTipoFaturamentoAction;
use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\DeleteTipoFaturamentoAction;
use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\ListTipoFaturamentoAction;
use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\ShowTipoFaturamentoAction;
use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\UpdateTipoFaturamentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\TipoFaturamento\StoreTipoFaturamentoRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\TipoFaturamento\UpdateTipoFaturamentoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TipoFaturamentoController extends Controller
{
    public function __construct(
        private readonly ListTipoFaturamentoAction $listAction,
        private readonly ShowTipoFaturamentoAction $showAction,
        private readonly CreateTipoFaturamentoAction $createAction,
        private readonly UpdateTipoFaturamentoAction $updateAction,
        private readonly DeleteTipoFaturamentoAction $deleteAction
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function show(string $uuid): JsonResponse
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreTipoFaturamentoRequest $request): JsonResponse
    {
        try {
            return response()->json(
                $this->createAction->execute($request->validated()),
                Response::HTTP_CREATED
            );
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdateTipoFaturamentoRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json($this->updateAction->execute($uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $this->deleteAction->execute($uuid);

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
