<?php

namespace App\Http\Controllers\Controladoria;

use App\Actions\Controladoria\ParametroGlobal\CreateParametroGlobalAction;
use App\Actions\Controladoria\ParametroGlobal\DeleteParametroGlobalAction;
use App\Actions\Controladoria\ParametroGlobal\ListParametroGlobalAction;
use App\Actions\Controladoria\ParametroGlobal\ShowParametroGlobalAction;
use App\Actions\Controladoria\ParametroGlobal\UpdateParametroGlobalAction;
use App\Http\Requests\Controladoria\ParametroGlobal\StoreParametroGlobalRequest;
use App\Http\Requests\Controladoria\ParametroGlobal\UpdateParametroGlobalRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParametroGlobalController
{
    public function index(Request $request, ListParametroGlobalAction $action): JsonResponse
    {
        try {
            $perPage = (int) $request->query('per_page', 15);
            return PaginatedResponse::make($action->execute($perPage));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function store(StoreParametroGlobalRequest $request, CreateParametroGlobalAction $action, ShowParametroGlobalAction $show): JsonResponse
    {
        try {
            $created = $action->execute($request->validated());
            return response()->json($show->execute($created->uuid), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function show(string $parametro_global, ShowParametroGlobalAction $action): JsonResponse
    {
        try {
            return response()->json($action->execute($parametro_global));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }

    public function update(UpdateParametroGlobalRequest $request, string $parametro_global, UpdateParametroGlobalAction $action, ShowParametroGlobalAction $show): JsonResponse
    {
        try {
            $updated = $action->execute($parametro_global, $request->validated());
            return response()->json($show->execute($updated->uuid));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $parametro_global, DeleteParametroGlobalAction $action): JsonResponse
    {
        try {
            $action->execute($parametro_global);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }
    }
}
