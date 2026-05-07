<?php

namespace App\Http\Controllers\Protocolo;

use App\Actions\Protocolo\Protocolo\CreateProtocoloAction;
use App\Actions\Protocolo\Protocolo\DeleteProtocoloAction;
use App\Actions\Protocolo\Protocolo\ListProtocoloAction;
use App\Actions\Protocolo\Protocolo\ShowProtocoloAction;
use App\Actions\Protocolo\Protocolo\UpdateProtocoloAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Protocolo\Protocolo\StoreProtocoloRequest;
use App\Http\Requests\Protocolo\Protocolo\UpdateProtocoloRequest;
use App\Http\Responses\PaginatedResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtocoloController extends Controller
{
    public function __construct(
        private readonly ListProtocoloAction $listAction,
        private readonly ShowProtocoloAction $showAction,
        private readonly CreateProtocoloAction $createAction,
        private readonly UpdateProtocoloAction $updateAction,
        private readonly DeleteProtocoloAction $deleteAction,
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

    public function store(StoreProtocoloRequest $request): JsonResponse
    {
        try {
            return response()->json($this->createAction->execute($request->validated()), Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(UpdateProtocoloRequest $request, string $uuid): JsonResponse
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
