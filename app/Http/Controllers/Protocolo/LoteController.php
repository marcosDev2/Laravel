<?php

namespace App\Http\Controllers\Protocolo;

use App\Actions\Protocolo\Lote\CreateLoteAction;
use App\Actions\Protocolo\Lote\DeleteLoteAction;
use App\Actions\Protocolo\Lote\ListLoteAction;
use App\Actions\Protocolo\Lote\ShowLoteAction;
use App\Actions\Protocolo\Lote\UpdateLoteAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Protocolo\Lote\StoreLoteRequest;
use App\Http\Requests\Protocolo\Lote\UpdateLoteRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoteController extends Controller
{
    public function __construct(
        private readonly ListLoteAction $listAction,
        private readonly ShowLoteAction $showAction,
        private readonly CreateLoteAction $createAction,
        private readonly UpdateLoteAction $updateAction,
        private readonly DeleteLoteAction $deleteAction,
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

    public function store(StoreLoteRequest $request): JsonResponse
    {
        try {
            return response()->json($this->createAction->execute($request->validated()), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdateLoteRequest $request, string $uuid): JsonResponse
    {
        try {
            return response()->json($this->updateAction->execute($uuid, $request->validated()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $this->deleteAction->execute($uuid);

            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
