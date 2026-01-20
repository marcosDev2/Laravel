<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Banco\CreateBancoAction;
use App\Actions\Crm\Banco\UpdateBancoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Banco\StoreBancoRequest;
use App\Http\Requests\Crm\Banco\UpdateBancoRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Repositories\Crm\Banco\BancoRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class BancoController extends Controller
{
    public function __construct(
        private readonly BancoRepository $repository,
        private readonly CreateBancoAction $createAction,
        private readonly UpdateBancoAction $updateAction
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

    public function store(StoreBancoRequest $request): JsonResponse
    {
        try {
            $banco = $this->createAction->execute($request->validated());
            return response()->json($banco, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string $uuid, UpdateBancoRequest $request): JsonResponse
    {
        try {
            $banco = $this->updateAction->execute($uuid, $request->validated());
            return response()->json($banco);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        $banco = $this->repository->findByUuidOrFail($uuid);
        $banco->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }
}
