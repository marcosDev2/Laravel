<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\Historico\CreateHistoricoAction;
use App\Actions\Controladoria\Historico\ListHistoricoAction;
use App\Actions\Controladoria\Historico\ShowHistoricoAction;
use App\Actions\Controladoria\Historico\UpdateHistoricoAction;
use App\Actions\Controladoria\Historico\DeleteHistoricoAction;
use App\Http\Requests\Controladoria\Historico\StoreHistoricoRequest;
use App\Http\Requests\Controladoria\Historico\UpdateHistoricoRequest;
use App\Enums\HistoricoTipo;
use DomainException;
use App\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HistoricoController
{
    public function index(Request $request, ListHistoricoAction $action): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            $empresasUuid = $request->query('empresas_uuid', $request->query('empresa_uuid'));
            $descricao = $request->query('descricao');
            $ativo = $request->query('ativo');

            $paginator = $action->execute(
                $empresasUuid,
                $perPage,
                $request->query('tipo'),
                $descricao,
                $ativo
            );
            return PaginatedResponse::make($paginator);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreHistoricoRequest $request, CreateHistoricoAction $action): JsonResponse
    {
        try {
            $historico = $action->execute($request->validated());
            return response()->json($historico, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $historico, ShowHistoricoAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($historico));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateHistoricoRequest $request, string $historico, UpdateHistoricoAction $action): JsonResponse
    {
        try {
            $action->execute($historico, $request->validated());
            return response()->json(null);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $historico, DeleteHistoricoAction $action): JsonResponse
    {
        try {
            $action->execute($historico);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function tipos(): JsonResponse
    {
        $items = array_map(fn(HistoricoTipo $t) => ['value' => $t->value, 'label' => $t->label()], HistoricoTipo::cases());
        return response()->json(['data' => $items]);
    }
}
