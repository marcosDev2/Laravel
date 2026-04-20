<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\CentroDeCusto\CreateCentroDeCustoAction;
use App\Actions\Controladoria\CentroDeCusto\ListCentroDeCustoAction;
use App\Actions\Controladoria\CentroDeCusto\ShowCentroDeCustoAction;
use App\Actions\Controladoria\CentroDeCusto\UpdateCentroDeCustoAction;
use App\Actions\Controladoria\CentroDeCusto\DeleteCentroDeCustoAction;
use App\Http\Requests\Controladoria\CentroDeCusto\StoreCentroDeCustoRequest;
use App\Http\Requests\Controladoria\CentroDeCusto\UpdateCentroDeCustoRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CentroDeCustoController
{
    public function index(Request $request, ListCentroDeCustoAction $action): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            $uuidPessoas = $request->query('uuid_pessoas', $request->query('uuid_pessoa'));
            $paginator = $action->execute($uuidPessoas, $perPage);
            return PaginatedResponse::make($paginator);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreCentroDeCustoRequest $request, CreateCentroDeCustoAction $action): JsonResponse
    {
        try {
            $item = $action->execute($request->validated());
            return response()->json($item, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $uuid, ShowCentroDeCustoAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateCentroDeCustoRequest $request, string $uuid, UpdateCentroDeCustoAction $action): JsonResponse
    {
        try {
            $item = $action->execute($uuid, $request->validated());
            return response()->json($item);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid, DeleteCentroDeCustoAction $action): JsonResponse
    {
        try {
            $action->execute($uuid);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
