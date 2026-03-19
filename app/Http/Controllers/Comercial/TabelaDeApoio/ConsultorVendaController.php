<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\ConsultorVenda\CreateConsultorVendaAction;
use App\Actions\Comercial\TabelaDeApoio\ConsultorVenda\DeleteConsultorVendaAction;
use App\Actions\Comercial\TabelaDeApoio\ConsultorVenda\ListConsultorVendaAction;
use App\Actions\Comercial\TabelaDeApoio\ConsultorVenda\ShowConsultorVendaAction;
use App\Actions\Comercial\TabelaDeApoio\ConsultorVenda\UpdateConsultorVendaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\ConsultorVenda\StoreConsultorVendaRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\ConsultorVenda\UpdateConsultorVendaRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConsultorVendaController extends Controller
{
    public function __construct(
        private readonly ListConsultorVendaAction $listAction,
        private readonly ShowConsultorVendaAction $showAction,
        private readonly CreateConsultorVendaAction $createAction,
        private readonly UpdateConsultorVendaAction $updateAction,
        private readonly DeleteConsultorVendaAction $deleteAction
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

    public function store(StoreConsultorVendaRequest $request): JsonResponse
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

    public function update(UpdateConsultorVendaRequest $request, string $uuid): JsonResponse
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
