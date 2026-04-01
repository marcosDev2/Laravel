<?php

namespace App\Http\Controllers\Controladoria;

use App\Http\Requests\Controladoria\OperacaoPadrao\StoreOperacaoPadraoEmpresaRequest;
use App\Http\Requests\Controladoria\OperacaoPadrao\UpdateOperacaoPadraoEmpresaRequest;
use App\Http\Requests\Controladoria\OperacaoPadrao\ReplicarOperacaoPadraoEmpresaRequest;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\CreateOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\UpdateOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\DeleteOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\ListOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\ShowOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\GetResumoOperacaoPadraoEmpresaAction;
use App\Actions\Controladoria\OperacaoPadraoEmpresa\ReplicarOperacaoPadraoEmpresaAction;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class OperacaoPadraoEmpresaController
{
    public function __construct()
    {
    }

    public function indexAll(ListOperacaoPadraoEmpresaAction $action): JsonResponse
    {
        return response()->json($action->execute());
    }

    public function index(ShowOperacaoPadraoEmpresaAction $action, string $operacao_padrao): JsonResponse
    {
        try {
            return response()->json($action->execute($operacao_padrao));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function resumoPorEmpresa(string $uuid_pessoa, GetResumoOperacaoPadraoEmpresaAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($uuid_pessoa));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function replicar(ReplicarOperacaoPadraoEmpresaRequest $request, ReplicarOperacaoPadraoEmpresaAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreOperacaoPadraoEmpresaRequest $request, CreateOperacaoPadraoEmpresaAction $action): JsonResponse
    {
        try {
            $data = $request->validated();

            $result = $action->execute($data['operacao_padrao_uuid'], $data);

            return response()->json(['data' => $result], Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(
        UpdateOperacaoPadraoEmpresaRequest $request,
        UpdateOperacaoPadraoEmpresaAction $action,
        string $operacao_padrao_empresa
    ): JsonResponse {
        try {
            $result = $action->execute($operacao_padrao_empresa, $request->validated());
            return response()->json(['data' => $result]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $operacao_padrao_empresa, DeleteOperacaoPadraoEmpresaAction $action): JsonResponse
    {
        try {
            $action->execute($operacao_padrao_empresa);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
