<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\PlanoPagamento\CreatePlanoPagamentoAction;
use App\Actions\Comercial\TabelaDeApoio\PlanoPagamento\DeletePlanoPagamentoAction;
use App\Actions\Comercial\TabelaDeApoio\PlanoPagamento\ListPlanoPagamentoAction;
use App\Actions\Comercial\TabelaDeApoio\PlanoPagamento\ShowPlanoPagamentoAction;
use App\Actions\Comercial\TabelaDeApoio\PlanoPagamento\UpdatePlanoPagamentoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\PlanoPagamento\StorePlanoPagamentoRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\PlanoPagamento\UpdatePlanoPagamentoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PlanoPagamentoController extends Controller
{
    public function __construct(
        private readonly ListPlanoPagamentoAction $listAction,
        private readonly ShowPlanoPagamentoAction $showAction,
        private readonly CreatePlanoPagamentoAction $createAction,
        private readonly UpdatePlanoPagamentoAction $updateAction,
        private readonly DeletePlanoPagamentoAction $deleteAction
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

    public function store(StorePlanoPagamentoRequest $request): JsonResponse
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

    public function update(UpdatePlanoPagamentoRequest $request, string $uuid): JsonResponse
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
