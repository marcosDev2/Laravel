<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\OperacaoPadrao\CreateOperacaoPadraoAction;
use App\Actions\Controladoria\OperacaoPadrao\DeleteOperacaoPadraoAction;
use App\Actions\Controladoria\OperacaoPadrao\ListOperacaoPadraoAction;
use App\Actions\Controladoria\OperacaoPadrao\ShowOperacaoPadraoAction;
use App\Actions\Controladoria\OperacaoPadrao\UpdateOperacaoPadraoAction;
use App\Http\Requests\Controladoria\OperacaoPadrao\StoreOperacaoPadraoRequest;
use App\Http\Requests\Controladoria\OperacaoPadrao\UpdateOperacaoPadraoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OperacaoPadraoController
{
    public function index(Request $request, ListOperacaoPadraoAction $action): JsonResponse
    {
        $validated = $request->validate([
            'pessoa_uuid' => ['required', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string'],
        ]);

        try {
            $paginator = $action->execute([
                'per_page' => (int) ($validated['per_page'] ?? 15),
                'pessoa_uuid' => $validated['pessoa_uuid'],
                'search' => $validated['search'] ?? null,
            ]);
            return PaginatedResponse::make($paginator);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreOperacaoPadraoRequest $request, CreateOperacaoPadraoAction $action, ShowOperacaoPadraoAction $show): JsonResponse
    {
        try {
            $operacao = $action->execute($request->validated());
            $resource = $show->execute($operacao->uuid);
            return response()->json($resource, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $uuid, ShowOperacaoPadraoAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateOperacaoPadraoRequest $request, string $uuid, UpdateOperacaoPadraoAction $action, ShowOperacaoPadraoAction $show): JsonResponse
    {
        try {
            $operacao = $action->execute($uuid, $request->validated());
            $resource = $show->execute($operacao->uuid);
            return response()->json($resource);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid, DeleteOperacaoPadraoAction $action): JsonResponse
    {
        try {
            $action->execute($uuid);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
