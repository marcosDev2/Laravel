<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\ParametroPorEmpresa\CreateParametroPorEmpresaAction;
use App\Actions\Controladoria\ParametroPorEmpresa\DeleteParametroPorEmpresaAction;
use App\Actions\Controladoria\ParametroPorEmpresa\ListParametroPorEmpresaAction;
use App\Actions\Controladoria\ParametroPorEmpresa\ShowParametroPorEmpresaAction;
use App\Actions\Controladoria\ParametroPorEmpresa\UpdateParametroPorEmpresaAction;
use App\Http\Requests\Controladoria\ParametroPorEmpresa\StoreParametroPorEmpresaRequest;
use App\Http\Requests\Controladoria\ParametroPorEmpresa\UpdateParametroPorEmpresaRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParametroPorEmpresaController
{
    public function index(Request $request, ListParametroPorEmpresaAction $action): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            return PaginatedResponse::make($action->execute($perPage, $request->query('uuid_pessoa')));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreParametroPorEmpresaRequest $request, CreateParametroPorEmpresaAction $action, ShowParametroPorEmpresaAction $show): JsonResponse
    {
        try {
            $created = $action->execute($request->validated());
            return response()->json($show->execute($created->uuid), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $parametro_por_empresa, ShowParametroPorEmpresaAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($parametro_por_empresa));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateParametroPorEmpresaRequest $request, string $parametro_por_empresa, UpdateParametroPorEmpresaAction $action, ShowParametroPorEmpresaAction $show): JsonResponse
    {
        try {
            $updated = $action->execute($parametro_por_empresa, $request->validated());
            return response()->json($show->execute($updated->uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $parametro_por_empresa, DeleteParametroPorEmpresaAction $action): JsonResponse
    {
        try {
            $action->execute($parametro_por_empresa);
            return response()->json(null, 200);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
