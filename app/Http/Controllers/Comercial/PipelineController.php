<?php

namespace App\Http\Controllers\Comercial;

use App\Actions\Comercial\Pipeline\AdvancePipelineFunilAction;
use App\Actions\Comercial\Pipeline\CreatePipelineAction;
use App\Actions\Comercial\Pipeline\CreatePipelineAnotacaoAction;
use App\Actions\Comercial\Pipeline\DeletePipelineAction;
use App\Actions\Comercial\Pipeline\DownloadPipelineAnotacaoAnexoAction;
use App\Actions\Comercial\Pipeline\ListPipelineAction;
use App\Actions\Comercial\Pipeline\ListPipelineAnotacoesAction;
use App\Actions\Comercial\Pipeline\ListPipelineLogsAction;
use App\Actions\Comercial\Pipeline\ListTransacoesFunilAction;
use App\Actions\Comercial\Pipeline\ShowPipelineAction;
use App\Actions\Comercial\Pipeline\ShowPipelineAnotacaoAction;
use App\Actions\Comercial\Pipeline\UpdatePipelineAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\Pipeline\AdvancePipelineFunilRequest;
use App\Http\Requests\Comercial\Pipeline\ListPipelineRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineAnotacaoRequest;
use App\Http\Requests\Comercial\Pipeline\StorePipelineRequest;
use App\Http\Requests\Comercial\Pipeline\UpdatePipelineRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PipelineController extends Controller
{
    public function __construct(
        private readonly ListPipelineAction $listAction,
        private readonly ShowPipelineAction $showAction,
        private readonly CreatePipelineAction $createAction,
        private readonly UpdatePipelineAction $updateAction,
        private readonly DeletePipelineAction $deleteAction,
        private readonly AdvancePipelineFunilAction $advanceFunilAction,
        private readonly ListTransacoesFunilAction $listTransacoesFunilAction,
        private readonly ListPipelineLogsAction $listLogsAction,
        private readonly ListPipelineAnotacoesAction $listAnotacoesAction,
        private readonly ShowPipelineAnotacaoAction $showAnotacaoAction,
        private readonly CreatePipelineAnotacaoAction $createAnotacaoAction,
        private readonly DownloadPipelineAnotacaoAnexoAction $downloadAnotacaoAnexoAction
    ) {
    }

    public function index(ListPipelineRequest $request): JsonResponse
    {
        return response()->json($this->listAction->execute($request->validated()));
    }

    public function show(string $uuid): JsonResponse
    {
        return response()->json($this->showAction->execute($uuid));
    }

    public function store(StorePipelineRequest $request): JsonResponse
    {
        try {
            return response()->json($this->createAction->execute($request->validated()), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdatePipelineRequest $request, string $uuid): JsonResponse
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

    public function updateFunil(AdvancePipelineFunilRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json($this->advanceFunilAction->execute($uuid, (int) $request->validated('funil')));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function transacoesFunil(string $uuid): JsonResponse
    {
        return response()->json($this->listTransacoesFunilAction->execute($uuid));
    }

    public function logs(string $uuid): JsonResponse
    {
        return response()->json($this->listLogsAction->execute($uuid));
    }

    public function anotacoes(string $uuid): JsonResponse
    {
        return response()->json($this->listAnotacoesAction->execute($uuid));
    }

    public function showAnotacao(string $uuid, string $anotacao): JsonResponse
    {
        return response()->json($this->showAnotacaoAction->execute($uuid, $anotacao));
    }

    public function storeAnotacao(StorePipelineAnotacaoRequest $request, string $uuid): JsonResponse
    {
        return response()->json(
            $this->createAnotacaoAction->execute($uuid, $request->validated()),
            Response::HTTP_CREATED
        );
    }

    public function downloadAnotacaoAnexo(string $uuid, string $anotacao, string $anexo)
    {
        return $this->downloadAnotacaoAnexoAction->execute($uuid, $anotacao, $anexo);
    }
}
