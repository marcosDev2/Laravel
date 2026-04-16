<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\CreatePipelineSlaFunilAction;
use App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\ListPipelineSlaFunilAction;
use App\Actions\Comercial\TabelaDeApoio\PipelineSlaFunil\UpdatePipelineSlaFunilAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\PipelineSlaFunil\StorePipelineSlaFunilRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\PipelineSlaFunil\UpdatePipelineSlaFunilRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PipelineSlaFunilController extends Controller
{
    public function __construct(
        private readonly ListPipelineSlaFunilAction $listAction,
        private readonly CreatePipelineSlaFunilAction $createAction,
        private readonly UpdatePipelineSlaFunilAction $updateAction
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->listAction->execute());
    }

    public function store(StorePipelineSlaFunilRequest $request): JsonResponse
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

    public function update(UpdatePipelineSlaFunilRequest $request, string $uuid): JsonResponse
    {
        return response()->json($this->updateAction->execute($uuid, $request->validated()));
    }
}
