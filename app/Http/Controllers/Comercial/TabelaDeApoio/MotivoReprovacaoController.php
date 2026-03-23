<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao\CreateMotivoReprovacaoAction;
use App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao\DeleteMotivoReprovacaoAction;
use App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao\ListMotivoReprovacaoAction;
use App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao\ShowMotivoReprovacaoAction;
use App\Actions\Comercial\TabelaDeApoio\MotivoReprovacao\UpdateMotivoReprovacaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\MotivoReprovacao\StoreMotivoReprovacaoRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\MotivoReprovacao\UpdateMotivoReprovacaoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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

    public function index(Request $request): JsonResponse
    {
        return PaginatedResponse::make($this->listAction->execute($request->all()));
    }

    public function show(string $uuid): JsonResponse
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StoreMotivoReprovacaoRequest $request): JsonResponse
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

    public function update(UpdateMotivoReprovacaoRequest $request, string $uuid): JsonResponse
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
