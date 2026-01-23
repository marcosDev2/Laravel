<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Socio\CreateSocioAction;
use App\Actions\Crm\Socio\UpdateSocioAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Socio\StoreSocioRequest;
use App\Http\Requests\Crm\Socio\UpdateSocioRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Models\Crm\Socio;
use App\Repositories\Crm\Socio\SocioRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SocioController extends Controller
{
    public function __construct(
        private readonly SocioRepository $repository,
        private readonly CreateSocioAction $createAction,
        private readonly UpdateSocioAction $updateAction
    ) {}

    public function index(): JsonResponse
    {
        $q = request()->query('q');
        $perPage = (int) request()->query('per_page', 15);

        return PaginatedResponse::make($this->repository->paginate($q, $perPage));
    }

    public function ativos(): JsonResponse
    {
        return DataResponse::make($this->repository->getAtivos());
    }

    public function show(string $uuid): JsonResponse
    {
        $socio = $this->repository->findByUuidOrFail($uuid);
        return DataResponse::make($socio);
    }

    public function store(StoreSocioRequest $request): JsonResponse
    {
        try {
            $socio = $this->createAction->execute($request->validated());
            return response()->json($socio, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(string $uuid, UpdateSocioRequest $request): JsonResponse
    {
        try {
            $socio = $this->updateAction->execute($uuid, $request->validated());
            return response()->json($socio);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $this->repository->deleteByUuid($uuid);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}