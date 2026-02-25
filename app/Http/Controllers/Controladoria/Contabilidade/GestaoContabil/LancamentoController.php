<?php

namespace App\Http\Controllers\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\CreateLancamentoPorContaAction;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\CreateLancamentoPorHistoricoAction;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\DeleteLancamentoAction;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\ListLancamentoAction;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\ShowLancamentoAction;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\TestContabilizacaoRotinaAction;
use App\Actions\Controladoria\Contabilidade\GestaoContabil\UpdateLancamentoAction;
use App\Http\Requests\Controladoria\Contabilidade\GestaoContabil\ContabilizacaoTesteRequest;
use App\Http\Requests\Controladoria\Contabilidade\GestaoContabil\StoreLancamentoPorContaRequest;
use App\Http\Requests\Controladoria\Contabilidade\GestaoContabil\StoreLancamentoPorHistoricoRequest;
use App\Http\Requests\Controladoria\Contabilidade\GestaoContabil\UpdateLancamentoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LancamentoController
{
    public function index(Request $request, ListLancamentoAction $action): JsonResponse
    {
        try {
            $filters = $request->only(['empresa_uuid', 'pessoa_uuid', 'data_inicio', 'data_fim', 'documento']);
            $perPage = (int) $request->query('per_page', 15);
            $paginator = $action->execute($filters, $perPage);
            return PaginatedResponse::make($paginator);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function storeByHistorico(StoreLancamentoPorHistoricoRequest $request, CreateLancamentoPorHistoricoAction $action): JsonResponse
    {
        try {
            $result = $action->execute($request->validated());
            return response()->json($result, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function storeByConta(StoreLancamentoPorContaRequest $request, CreateLancamentoPorContaAction $action): JsonResponse
    {
        try {
            $result = $action->execute($request->validated());
            return response()->json($result, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function contabilizacaoTeste(ContabilizacaoTesteRequest $request, TestContabilizacaoRotinaAction $action): JsonResponse
    {
        try {
            $result = $action->execute($request->validated());
            return response()->json($result, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $uuid, ShowLancamentoAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateLancamentoRequest $request, string $uuid, UpdateLancamentoAction $action): JsonResponse
    {
        try {
            $result = $action->execute($uuid, $request->validated());
            return response()->json($result);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid, DeleteLancamentoAction $action): JsonResponse
    {
        try {
            $action->execute($uuid);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
