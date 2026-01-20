<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Regiao\CreateRegiaoAction;
use App\Actions\Crm\Regiao\UpdateRegiaoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Regiao\StoreRegiaoRequest;
use App\Http\Requests\Crm\Regiao\UpdateRegiaoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Regiao\RegiaoRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RegiaoController extends Controller
{
    public function __construct(
        private readonly RegiaoRepository $repository,
        private readonly CreateRegiaoAction $createAction,
        private readonly UpdateRegiaoAction $updateAction
    ) {}

    public function index(): JsonResponse
    {
        $q = request()->query('q');
        $perPage = (int) request()->query('per_page', 15);

        return PaginatedResponse::make($this->repository->paginate($q, $perPage));
    }

    public function show(string $uuid): JsonResponse
    {
        return DataResponse::make($this->repository->findByUuidOrFail($uuid));
    }

    public function store(StoreRegiaoRequest $request): JsonResponse
    {
        try {
            $regiao = $this->createAction->execute($request->validated());
            return response()->json($regiao, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string $uuid, UpdateRegiaoRequest $request): JsonResponse
    {
        try {
            $regiao = $this->updateAction->execute($uuid, $request->validated());
            return response()->json($regiao);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $regiao = $this->repository->findByUuidOrFail($uuid);
        $regiao->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
