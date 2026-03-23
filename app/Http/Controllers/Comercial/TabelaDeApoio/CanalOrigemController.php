<?php

namespace App\Http\Controllers\Comercial\TabelaDeApoio;

use App\Actions\Comercial\TabelaDeApoio\CanalOrigem\CreateCanalOrigemAction;
use App\Actions\Comercial\TabelaDeApoio\CanalOrigem\DeleteCanalOrigemAction;
use App\Actions\Comercial\TabelaDeApoio\CanalOrigem\ListCanalOrigemAction;
use App\Actions\Comercial\TabelaDeApoio\CanalOrigem\ShowCanalOrigemAction;
use App\Actions\Comercial\TabelaDeApoio\CanalOrigem\UpdateCanalOrigemAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Comercial\TabelaDeApoio\CanalOrigem\StoreCanalOrigemRequest;
use App\Http\Requests\Comercial\TabelaDeApoio\CanalOrigem\UpdateCanalOrigemRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanalOrigemController extends Controller
{
    public function __construct(
        private readonly ListCanalOrigemAction $listAction,
        private readonly ShowCanalOrigemAction $showAction,
        private readonly CreateCanalOrigemAction $createAction,
        private readonly UpdateCanalOrigemAction $updateAction,
        private readonly DeleteCanalOrigemAction $deleteAction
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

    public function store(StoreCanalOrigemRequest $request): JsonResponse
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

    public function update(UpdateCanalOrigemRequest $request, string $uuid): JsonResponse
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
