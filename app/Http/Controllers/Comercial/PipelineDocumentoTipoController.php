<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\Pipeline\DocumentoTipo\CreatePipelineDocumentoTipoAction;
use App\Actions\Comercial\Pipeline\DocumentoTipo\DeletePipelineDocumentoTipoAction;
use App\Actions\Comercial\Pipeline\DocumentoTipo\ListPipelineDocumentoTipoAction;
use App\Actions\Comercial\Pipeline\DocumentoTipo\ShowPipelineDocumentoTipoAction;
use App\Actions\Comercial\Pipeline\DocumentoTipo\UpdatePipelineDocumentoTipoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\Pipeline\DocumentoTipo\StorePipelineDocumentoTipoRequest;
use App\Http\Requests\Comercial\Pipeline\DocumentoTipo\UpdatePipelineDocumentoTipoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PipelineDocumentoTipoController extends Controller
{
    public function __construct(
        private readonly ListPipelineDocumentoTipoAction $listAction,
        private readonly ShowPipelineDocumentoTipoAction $showAction,
        private readonly CreatePipelineDocumentoTipoAction $createAction,
        private readonly UpdatePipelineDocumentoTipoAction $updateAction,
        private readonly DeletePipelineDocumentoTipoAction $deleteAction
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

    public function store(StorePipelineDocumentoTipoRequest $request): JsonResponse
    {
        try {
            return response()->json($this->createAction->execute($request->validated()), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdatePipelineDocumentoTipoRequest $request, string $uuid): JsonResponse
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
